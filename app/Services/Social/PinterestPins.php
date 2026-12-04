<?php

namespace App\Services\Social;

use App\Models\SocialAccount;
use Illuminate\Support\Carbon;

final class PinterestPins implements OAuthProvider, RefreshableSocialProvider
{
    private const SCOPES = ['boards:read', 'pins:write', 'user_accounts:read'];

    public function __construct(private SocialTransport $http) {}

    public function key(): string
    {
        return 'pinterest';
    }

    public function authorizationUrl(string $state, string $redirect, string $verifier): string
    {
        $this->http->requireEnabled($this->key());

        return 'https://www.pinterest.com/oauth/?'.http_build_query([
            'client_id' => $this->appCredentials()[0], 'response_type' => 'code', 'redirect_uri' => $redirect,
            'state' => $state, 'scope' => implode(',', self::SCOPES),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchange(string $code, string $redirect, string $verifier): array
    {
        $credentials = $this->grant(['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $redirect, 'continuous_refresh' => 'true']);
        $owner = $this->owner($credentials['access_token']);
        $boards = $this->http->request($this->key(), 'GET', '/v5/boards', ['page_size' => 25], $credentials['access_token'])['body']['items'] ?? [];
        $destinations = [];
        if (! is_array($boards)) {
            throw new SocialFailure('invalid_provider_response');
        }
        foreach (array_slice($boards, 0, 25) as $board) {
            $id = $board['id'] ?? '';
            if (is_string($id) && $this->isBoard($board, $id, $owner)) {
                $destinations[$id] = ['name' => $board['name'], 'credentials' => $credentials];
            }
        }

        return $destinations;
    }

    public function verify(array $credentials, string $destination): array
    {
        if (! preg_match('/^[0-9]{1,30}$/D', $destination) || array_diff(self::SCOPES, $credentials['scopes'] ?? [])
            || ($credentials['expires_at'] ?? 0) <= now()->timestamp) {
            throw new SocialFailure('permission_denied');
        }
        $token = $credentials['access_token'];
        $owner = $this->owner($token);
        $board = $this->http->request($this->key(), 'GET', '/v5/boards/'.$destination, [], $token)['body'];
        if (! $this->isBoard($board, $destination, $owner)) {
            throw new SocialFailure('permission_denied');
        }

        return ['remote_key' => $destination, 'name' => $board['name'], 'credentials' => $credentials,
            'permissions' => self::SCOPES, 'expires_at' => Carbon::createFromTimestampUTC($credentials['expires_at'])];
    }

    public function canRefresh(array $credentials): bool
    {
        return $this->validToken($credentials['refresh_token'] ?? null) && ($credentials['refresh_expires_at'] ?? 0) > now()->timestamp;
    }

    public function refresh(array $credentials): array
    {
        if (! $this->canRefresh($credentials)) {
            throw new SocialFailure('refresh_unavailable');
        }

        return $this->grant(['grant_type' => 'refresh_token', 'refresh_token' => $credentials['refresh_token']]);
    }

    public function publish(SocialAccount $account, array $payload): array
    {
        if (empty($payload['image_url']) || ! preg_match('/^[0-9]{1,30}$/D', $account->remote_account_key)) {
            throw new SocialFailure('provider_requires_image');
        }
        if (($payload['image_generated'] ?? false) || strlen($payload['url']) > 2048) {
            throw new SocialFailure('unsupported_provider_payload');
        }
        $description = trim($payload['text']."\n\n".($payload['image_credit'] ?? ''));
        if (mb_strlen($description) > 800) {
            $description = $payload['image_credit'] ?? '';
        }
        $reply = $this->http->request($this->key(), 'POST', '/v5/pins', [
            'board_id' => $account->remote_account_key, 'link' => $payload['url'],
            'title' => mb_strlen($payload['headline']) <= 100 ? $payload['headline'] : '',
            'description' => $description, 'alt_text' => $payload['image_alt'] ?? '',
            'media_source' => ['source_type' => 'image_url', 'url' => $payload['image_url']],
        ], $account->encrypted_credentials['access_token'], publishing: true);
        $id = $reply['body']['id'] ?? '';
        if (! is_string($id) || ! preg_match('/^[0-9]{1,30}$/D', $id) || ($reply['body']['board_id'] ?? '') !== $account->remote_account_key) {
            throw new SocialFailure('invalid_publication_receipt', $reply['status'], uncertain: true);
        }

        return ['id' => $id, 'url' => null, 'status' => $reply['status']];
    }

    private function isBoard(array $board, string $id, string $owner): bool
    {
        return preg_match('/^[0-9]{1,30}$/D', $id) && ($board['id'] ?? '') === $id && ($board['privacy'] ?? '') === 'PUBLIC'
            && ($board['owner']['username'] ?? '') === $owner && is_string($board['name'] ?? null);
    }

    private function owner(string $token): string
    {
        $profile = $this->http->request($this->key(), 'GET', '/v5/user_account', [], $token)['body'];
        if (($profile['account_type'] ?? '') !== 'BUSINESS' || ! is_string($profile['username'] ?? null) || $profile['username'] === '') {
            throw new SocialFailure('permission_denied');
        }

        return $profile['username'];
    }

    private function grant(array $data): array
    {
        $reply = $this->http->request($this->key(), 'POST', '/v5/oauth/token', $data, form: true, basic: $this->appCredentials())['body'];
        $scopes = is_string($reply['scope'] ?? null) ? preg_split('/[\s,]+/', $reply['scope'], -1, PREG_SPLIT_NO_EMPTY) : [];
        if (array_diff(self::SCOPES, $scopes) || ! $this->validToken($reply['access_token'] ?? null) || ! $this->validToken($reply['refresh_token'] ?? null)
            || strtolower((string) ($reply['token_type'] ?? '')) !== 'bearer'
            || ! is_int($reply['expires_in'] ?? null) || $reply['expires_in'] < 60 || $reply['expires_in'] > 32000000
            || ! is_int($reply['refresh_token_expires_in'] ?? null) || $reply['refresh_token_expires_in'] < 60 || $reply['refresh_token_expires_in'] > 32000000) {
            throw new SocialFailure('invalid_provider_grant');
        }

        return ['access_token' => $reply['access_token'], 'refresh_token' => $reply['refresh_token'], 'scopes' => $scopes,
            'expires_at' => now()->timestamp + $reply['expires_in'], 'refresh_expires_at' => now()->timestamp + $reply['refresh_token_expires_in']];
    }

    private function validToken(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[\x21-\x7e]{1,4096}$/D', $value);
    }

    private function appCredentials(): array
    {
        $config = config('social.pinterest');
        if (empty($config['client_id']) || empty($config['client_secret'])) {
            throw new SocialFailure('provider_app_not_configured');
        }

        return [$config['client_id'], $config['client_secret']];
    }
}
