<?php

namespace App\Services\Social;

use App\Models\SocialAccount;
use Illuminate\Support\Carbon;

final class XPosts implements OAuthProvider
{
    private const SCOPES = ['tweet.read', 'tweet.write', 'users.read', 'offline.access'];

    public function __construct(private SocialTransport $http) {}

    public function key(): string
    {
        return 'x';
    }

    private function configuration(): array
    {
        $config = config('social.x');
        if (! $config['client_id'] || ! $config['client_secret']) {
            throw new SocialFailure('x_app_not_configured');
        }

        return $config;
    }

    public function authorizationUrl(string $state, string $redirect, string $verifier): string
    {
        $this->http->requireEnabled($this->key());

        return 'https://x.com/i/oauth2/authorize?'.http_build_query([
            'client_id' => $this->configuration()['client_id'], 'redirect_uri' => $redirect, 'state' => $state,
            'scope' => implode(' ', self::SCOPES), 'response_type' => 'code', 'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchange(string $code, string $redirect, string $verifier): array
    {
        $credential = $this->token(['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $redirect, 'code_verifier' => $verifier]);
        $verified = $this->verify($credential, '');

        return [$verified['remote_key'] => ['name' => $verified['name'], 'credentials' => $credential]];
    }

    public function refresh(array $credential): array
    {
        return $this->token(['grant_type' => 'refresh_token', 'refresh_token' => $credential['refresh_token'] ?? throw new SocialFailure('refresh_unavailable')]);
    }

    public function revoke(array $credential): void
    {
        $config = $this->configuration();
        $basic = [$config['client_id'], $config['client_secret']];
        foreach (['refresh_token', 'access_token'] as $type) {
            if (! empty($credential[$type])) {
                $this->http->request($this->key(), 'POST', '/2/oauth2/revoke', ['token' => $credential[$type], 'token_type_hint' => $type], form: true, basic: $basic);
            }
        }
    }

    private function token(array $data): array
    {
        $config = $this->configuration();
        $result = $this->http->request($this->key(), 'POST', '/2/oauth2/token', $data, form: true, basic: [$config['client_id'], $config['client_secret']])['body'];
        $scopes = preg_split('/\s+/', (string) ($result['scope'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
        if (! $this->validToken($result['access_token'] ?? null) || ! $this->validToken($result['refresh_token'] ?? null)
            || strtolower((string) ($result['token_type'] ?? '')) !== 'bearer' || array_diff(self::SCOPES, $scopes)
            || ! is_int($result['expires_in'] ?? null) || $result['expires_in'] < 30 || $result['expires_in'] > 86400) {
            throw new SocialFailure('invalid_x_grant');
        }

        return ['access_token' => $result['access_token'], 'refresh_token' => $result['refresh_token'], 'scopes' => $scopes, 'expires_at' => now()->addSeconds($result['expires_in'])->timestamp];
    }

    private function validToken(mixed $token): bool
    {
        return is_string($token) && strlen($token) <= 4096 && preg_match('/^[\x21-\x7e]+$/D', $token);
    }

    public function verify(array $credentials, string $destination): array
    {
        if (! $this->validToken($credentials['access_token'] ?? null) || array_diff(self::SCOPES, $credentials['scopes'] ?? [])
            || ($credentials['expires_at'] ?? 0) <= now()->timestamp) {
            throw new SocialFailure('invalid_x_grant');
        }
        $user = $this->http->request($this->key(), 'GET', '/2/users/me', [], $credentials['access_token'])['body']['data'] ?? [];
        $id = (string) ($user['id'] ?? '');
        if (! preg_match('/^[0-9]{1,22}$/D', $id) || ($destination !== '' && $id !== $destination)) {
            throw new SocialFailure('x_account_mismatch');
        }

        return [
            'remote_key' => $id, 'name' => (string) ($user['name'] ?? $id), 'credentials' => $credentials,
            'permissions' => $credentials['scopes'], 'expires_at' => Carbon::createFromTimestampUTC($credentials['expires_at']),
        ];
    }

    public function publish(SocialAccount $account, array $payload): array
    {
        $result = $this->http->request($this->key(), 'POST', '/2/tweets', ['text' => $this->format($payload)], $account->encrypted_credentials['access_token'], publishing: true);
        $id = (string) ($result['body']['data']['id'] ?? '');
        if (! preg_match('/^[0-9]{1,22}$/D', $id)) {
            throw new SocialFailure('invalid_publication_receipt', $result['status'], uncertain: true);
        }

        return ['id' => $id, 'url' => 'https://x.com/i/status/'.$id, 'status' => $result['status']];
    }

    public function lookup(SocialAccount $account, array $payload, string $id, \DateTimeInterface $attemptAt): string
    {
        if (! preg_match('/^[0-9]{1,22}$/D', $id)) {
            throw new SocialFailure('invalid_remote_post_reference');
        }
        $row = $this->http->request($this->key(), 'GET', '/2/tweets/'.$id, ['tweet.fields' => 'author_id,created_at,entities'], $account->encrypted_credentials['access_token'])['body']['data'] ?? [];
        $createdAt = strtotime($row['created_at'] ?? '');
        $text = $row['text'] ?? '';
        foreach ($row['entities']['urls'] ?? [] as $url) {
            if (($url['expanded_url'] ?? '') === $payload['url'] && is_string($url['url'] ?? null)) {
                $text = str_replace($url['url'], $payload['url'], $text);
            }
        }
        if (($row['id'] ?? null) !== $id || ($row['author_id'] ?? null) !== $account->remote_account_key
            || $text !== $this->format($payload) || $createdAt === false
            || $createdAt < $attemptAt->getTimestamp() - 5 || $createdAt > $attemptAt->getTimestamp() + 120) {
            throw new SocialFailure('remote_post_not_verified');
        }

        return 'https://x.com/i/status/'.$id;
    }

    private function format(array $payload): string
    {
        return trim($payload['text']."\n".$payload['url']);
    }
}
