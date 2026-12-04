<?php

namespace App\Services\Social;

use App\Models\SocialAccount;
use Illuminate\Support\Carbon;

final class FacebookPages implements OAuthProvider
{
    private const SCOPES = ['pages_show_list', 'pages_read_engagement', 'pages_manage_posts'];

    private const MAX_PAGE_REQUESTS = 5;

    public function __construct(private SocialTransport $http) {}

    public function key(): string
    {
        return 'facebook';
    }

    private function configuration(): array
    {
        $config = config('social.facebook');
        if (! preg_match('/^[0-9]{1,30}$/D', (string) $config['client_id']) || ! $config['client_secret'] || ! preg_match('/^v[0-9]{1,3}\.[0-9]{1,2}$/D', $config['version'])) {
            throw new SocialFailure('facebook_app_not_configured');
        }

        return $config;
    }

    public function authorizationUrl(string $state, string $redirect, string $verifier): string
    {
        $this->http->requireEnabled($this->key());
        $config = $this->configuration();

        return 'https://www.facebook.com/'.$config['version'].'/dialog/oauth?'.http_build_query([
            'client_id' => $config['client_id'], 'redirect_uri' => $redirect, 'state' => $state,
            'scope' => implode(',', self::SCOPES), 'response_type' => 'code',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchange(string $code, string $redirect, string $verifier): array
    {
        $config = $this->configuration();
        $reply = $this->http->request($this->key(), 'GET', '/'.$config['version'].'/oauth/access_token', [
            'client_id' => $config['client_id'], 'client_secret' => $config['client_secret'],
            'redirect_uri' => $redirect, 'code' => $code,
        ])['body'];
        $token = $this->token($reply['access_token'] ?? null);
        $fields = ['fields' => 'id,name,access_token,tasks', 'limit' => 25];
        $destinations = [];
        $seenCursors = [];
        for ($number = 0; $number < self::MAX_PAGE_REQUESTS; $number++) {
            $response = $this->get('/me/accounts', $token, $fields);
            if (! is_array($response['data'] ?? null)) {
                throw new SocialFailure('invalid_provider_response');
            }
            foreach (array_slice($response['data'], 0, 25) as $page) {
                $id = $page['id'] ?? null;
                if ((! is_int($id) && ! is_string($id)) || ! preg_match('/^[0-9]{1,30}$/D', (string) $id)
                    || isset($destinations[$id]) || ! is_string($page['access_token'] ?? null)
                    || ! preg_match('/^[\x21-\x7e]{1,4096}$/D', $page['access_token'])
                    || ! is_array($page['tasks'] ?? null)
                    || ! array_intersect($page['tasks'], ['CREATE_CONTENT', 'PROFILE_PLUS_CREATE_CONTENT', 'PROFILE_PLUS_FULL_CONTROL'])) {
                    continue;
                }
                $name = is_string($page['name'] ?? null) ? $page['name'] : (string) $id;
                $destinations[$id] = ['name' => mb_substr($name, 0, 120), 'credentials' => ['access_token' => $page['access_token']]];
            }
            // Request the next cursor against the same fixed endpoint. Never follow a provider-supplied URL.
            $after = $response['paging']['cursors']['after'] ?? null;
            if (empty($response['paging']['next']) || ! is_string($after)
                || ! preg_match('~^[A-Za-z0-9_+/=-]{1,1024}$~D', $after) || isset($seenCursors[$after])) {
                break;
            }
            $seenCursors[$after] = true;
            $fields['after'] = $after;
        }

        return $destinations;
    }

    public function verify(array $credentials, string $destination): array
    {
        $config = $this->configuration();
        $token = $this->token($credentials['access_token'] ?? null);
        $debug = $this->get('/debug_token', $config['client_id'].'|'.$config['client_secret'], ['input_token' => $token])['data'] ?? [];
        $scopes = $debug['scopes'] ?? [];
        if (($debug['is_valid'] ?? false) !== true || ($debug['type'] ?? '') !== 'PAGE' || ! is_array($scopes)
            || (string) ($debug['app_id'] ?? '') !== (string) $config['client_id'] || array_diff(self::SCOPES, $scopes)) {
            throw new SocialFailure('facebook_page_permissions_missing');
        }
        $granular = $debug['granular_scopes'] ?? [];
        if (! is_array($granular)) {
            throw new SocialFailure('facebook_page_permissions_missing');
        }
        foreach ($granular as $grant) {
            if (in_array($grant['scope'] ?? '', self::SCOPES, true)
                && isset($grant['target_ids']) && (! is_array($grant['target_ids'])
                    || ! in_array($destination, array_map(fn ($target) => is_int($target) ? (string) $target : $target, $grant['target_ids']), true))) {
                throw new SocialFailure('facebook_page_scope_mismatch');
            }
        }
        $page = $this->get('/me', $token, ['fields' => 'id,name']);
        if (! preg_match('/^[0-9]{1,30}$/D', $destination) || (string) ($page['id'] ?? '') !== $destination) {
            throw new SocialFailure('facebook_page_mismatch');
        }
        $timestamp = array_filter([(int) ($debug['expires_at'] ?? 0), (int) ($debug['data_access_expires_at'] ?? 0)]);
        $expiry = $timestamp ? Carbon::createFromTimestampUTC(min($timestamp)) : null;
        if ($expiry?->isPast()) {
            throw new SocialFailure('credential_expired');
        }

        return ['remote_key' => $destination, 'name' => (string) ($page['name'] ?? $destination), 'credentials' => ['access_token' => $token], 'permissions' => self::SCOPES, 'expires_at' => $expiry];
    }

    public function publish(SocialAccount $account, array $payload): array
    {
        if (! preg_match('/^[0-9]{1,30}$/D', $account->remote_account_key)) {
            throw new SocialFailure('facebook_page_mismatch');
        }
        $config = $this->configuration();
        $token = $this->token($account->encrypted_credentials['access_token'] ?? null);
        $params = [
            'message' => $payload['text'], 'link' => $payload['url'], 'published' => true,
            'appsecret_proof' => hash_hmac('sha256', $token, $config['client_secret']),
        ];
        $edge = 'feed';
        if (isset($payload['image_url'])) {
            $edge = 'photos';
            $params['caption'] = SocialCaption::withLink($payload);
            $params['url'] = $payload['image_url'];
            unset($params['link'], $params['message']);
            if (! empty($payload['image_alt'])) {
                $params['alt_text_custom'] = $payload['image_alt'];
            }
        }
        $reply = $this->http->request($this->key(), 'POST', '/'.$config['version'].'/'.$account->remote_account_key.'/'.$edge, $params, $token, publishing: true);
        $id = (string) ($reply['body'][$edge === 'photos' ? 'post_id' : 'id'] ?? '');
        if ($edge === 'photos' && ! preg_match('/^[0-9]{1,30}$/D', (string) ($reply['body']['id'] ?? ''))) {
            throw new SocialFailure('invalid_publication_receipt', $reply['status'], uncertain: true);
        }
        if (! preg_match('/^'.preg_quote($account->remote_account_key, '/').'_[0-9]{1,30}$/D', $id)) {
            throw new SocialFailure('invalid_publication_receipt', $reply['status'], uncertain: true);
        }

        return ['id' => $id, 'url' => null, 'status' => $reply['status']];
    }

    private function get(string $path, string $token, array $fields): array
    {
        $config = $this->configuration();
        if ($path !== '/debug_token') {
            $fields['appsecret_proof'] = hash_hmac('sha256', $token, $config['client_secret']);
        }

        return $this->http->request($this->key(), 'GET', '/'.$config['version'].$path, $fields, $token)['body'];
    }

    private function token(mixed $value): string
    {
        if (! is_string($value) || $value === '' || strlen($value) > 4096 || preg_match('/[\x00-\x20\x7f]/', $value)) {
            throw new SocialFailure('invalid_credential');
        }

        return $value;
    }
}
