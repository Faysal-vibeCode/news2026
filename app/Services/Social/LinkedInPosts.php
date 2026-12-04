<?php

namespace App\Services\Social;

use App\Models\SocialAccount;
use Illuminate\Support\Carbon;

final class LinkedInPosts implements OAuthProvider
{
    private const SCOPES = ['openid', 'profile', 'w_member_social'];

    public function __construct(private SocialTransport $http) {}

    public function key(): string
    {
        return 'linkedin';
    }

    public function authorizationUrl(string $state, string $redirect, string $verifier): string
    {
        $this->http->requireEnabled($this->key());

        return 'https://www.linkedin.com/oauth/v2/authorization?'.http_build_query($this->credentials(false) + [
            'response_type' => 'code', 'redirect_uri' => $redirect, 'state' => $state, 'scope' => implode(' ', self::SCOPES),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchange(string $code, string $redirect, string $verifier): array
    {
        $reply = $this->http->request($this->key(), 'POST', '/oauth/v2/accessToken', $this->credentials() + [
            'grant_type' => 'authorization_code', 'redirect_uri' => $redirect, 'code' => $code,
        ], form: true, authHost: true)['body'];
        $credential = ['access_token' => $this->token($reply['access_token'] ?? null)];
        $verified = $this->verifyMember($credential, null);

        return [$verified['remote_key'] => ['name' => $verified['name'], 'credentials' => $credential]];
    }

    public function verify(array $credentials, string $destination): array
    {
        return $this->verifyMember($credentials, $destination);
    }

    private function verifyMember(array $credentials, ?string $destination): array
    {
        $token = $this->token($credentials['access_token'] ?? null);
        $grant = $this->http->request($this->key(), 'POST', '/oauth/v2/introspectToken', $this->credentials() + ['token' => $token], form: true, authHost: true)['body'];
        $scopes = is_string($grant['scope'] ?? null) ? preg_split('/[\s,]+/', $grant['scope'], -1, PREG_SPLIT_NO_EMPTY) : [];
        if (($grant['active'] ?? false) !== true || array_diff(self::SCOPES, $scopes) || ! is_int($grant['expires_at'] ?? null) || $grant['expires_at'] <= now()->timestamp
            || (isset($grant['client_id']) && $grant['client_id'] !== $this->credentials(false)['client_id'])) {
            throw new SocialFailure('permission_denied');
        }
        $profile = $this->http->request($this->key(), 'GET', '/v2/userinfo', [], $token)['body'];
        $id = $profile['sub'] ?? '';
        if (! is_string($id) || ! preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $id) || ($destination !== null && $destination !== $id)) {
            throw new SocialFailure('permission_denied');
        }

        return ['remote_key' => $id, 'name' => (string) ($profile['name'] ?? $id), 'credentials' => $credentials,
            'permissions' => self::SCOPES, 'expires_at' => Carbon::createFromTimestampUTC($grant['expires_at'])];
    }

    public function publish(SocialAccount $account, array $payload): array
    {
        if (isset($payload['image_url']) || ! preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $account->remote_account_key)) {
            throw new SocialFailure('unsupported_provider_payload');
        }
        $reply = $this->http->request($this->key(), 'POST', '/rest/posts', [
            'author' => 'urn:li:person:'.$account->remote_account_key,
            'commentary' => SocialCaption::withLink($payload),
            'visibility' => 'PUBLIC',
            'distribution' => ['feedDistribution' => 'MAIN_FEED', 'targetEntities' => [], 'thirdPartyDistributionChannels' => []],
            'content' => ['article' => ['source' => $payload['url']]],
            'lifecycleState' => 'PUBLISHED',
        ], $this->token($account->encrypted_credentials['access_token'] ?? null), publishing: true);
        if ($reply['status'] !== 201 || ! preg_match('/^urn:li:(?:share|ugcPost):[0-9]{1,30}$/D', $reply['post_id'] ?? '')) {
            throw new SocialFailure('invalid_publication_receipt', $reply['status'], uncertain: true);
        }

        return ['id' => $reply['post_id'], 'url' => null, 'status' => $reply['status']];
    }

    private function credentials(bool $includeSecret = true): array
    {
        $config = config('social.linkedin');
        if (empty($config['client_id']) || empty($config['client_secret'])) {
            throw new SocialFailure('provider_app_not_configured');
        }

        return ['client_id' => $config['client_id']] + ($includeSecret ? ['client_secret' => $config['client_secret']] : []);
    }

    private function token(mixed $value): string
    {
        if (! is_string($value) || ! preg_match('/^[\x21-\x7e]{1,4096}$/D', $value)) {
            throw new SocialFailure('invalid_credential');
        }

        return $value;
    }
}
