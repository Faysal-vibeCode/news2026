<?php

namespace App\Services\Social;

use App\Models\SocialAccount;
use Illuminate\Support\Carbon;

abstract class MetaContainerPosts implements OAuthProvider, RefreshableSocialProvider, StagedSocialProvider
{
    public function __construct(protected SocialTransport $http) {}

    abstract protected function scopes(): array;

    abstract protected function apiVersion(): string;

    abstract protected function edges(): array;

    abstract protected function container(array $payload): array;

    abstract protected function refreshGrantType(): string;

    public function needsPreparation(array $payload): bool
    {
        return true;
    }

    public function prepare(SocialAccount $account, array $payload, ?string $existingId): array
    {
        $token = $this->token($account->encrypted_credentials['access_token'] ?? null);
        if ($existingId === null) {
            $data = $this->http->request($this->key(), 'POST', $this->edge($account, 0), $this->container($payload), $token, publishing: true)['body'];
            $id = $this->id($data['id'] ?? null, uncertain: true);

            return ['id' => $id, 'ready' => $this->key() === 'threads' && ! isset($payload['image_url'])];
        }
        $field = $this->key() === 'instagram' ? 'status_code' : 'status';
        $data = $this->http->request($this->key(), 'GET', $this->apiVersion().'/'.$this->id($existingId), ['fields' => $field], $token)['body'];
        if ((string) ($data['id'] ?? '') !== $existingId) {
            throw new SocialFailure('unverified_provider_media');
        }

        return match ($data[$field] ?? null) {
            'FINISHED' => ['id' => $existingId, 'ready' => true],
            'IN_PROGRESS' => ['id' => $existingId, 'ready' => false],
            'PUBLISHED' => throw new SocialFailure('provider_media_already_published', uncertain: true),
            default => throw new SocialFailure('provider_media_unavailable'),
        };
    }

    public function publish(SocialAccount $account, array $payload): array
    {
        $id = $this->id($payload['provider_media_id'] ?? null);
        $token = $this->token($account->encrypted_credentials['access_token'] ?? null);
        $reply = $this->http->request($this->key(), 'POST', $this->edge($account, 1), ['creation_id' => $id], $token, publishing: true);

        return ['id' => $this->id($reply['body']['id'] ?? null, uncertain: true), 'url' => null, 'status' => $reply['status']];
    }

    public function canRefresh(array $credentials): bool
    {
        return is_string($credentials['access_token'] ?? null) && ($credentials['issued_at'] ?? PHP_INT_MAX) <= now()->subDay()->timestamp
            && ($credentials['expires_at'] ?? 0) > now()->timestamp;
    }

    public function refresh(array $credentials): array
    {
        if (! $this->canRefresh($credentials)) {
            throw new SocialFailure('refresh_unavailable');
        }
        $result = $this->http->request($this->key(), 'GET', '/refresh_access_token', [
            'grant_type' => $this->refreshGrantType(), 'access_token' => $this->token($credentials['access_token']),
        ])['body'];

        return array_replace($credentials, $this->longLivedToken($result));
    }

    protected function authorization(string $url, string $state, string $redirect): string
    {
        $this->http->requireEnabled($this->key());
        [$client] = $this->appCredentials();

        return $url.'?'.http_build_query([
            'client_id' => $client, 'redirect_uri' => $redirect, 'state' => $state,
            'scope' => implode(',', $this->scopes()), 'response_type' => 'code',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    protected function appCredentials(): array
    {
        $config = config('social.'.$this->key());
        if (! preg_match('/^[0-9]{1,30}$/D', (string) ($config['client_id'] ?? '')) || empty($config['client_secret'])) {
            throw new SocialFailure('provider_app_not_configured');
        }

        return [$config['client_id'], $config['client_secret']];
    }

    protected function longLivedToken(array $response): array
    {
        $expiry = $response['expires_in'] ?? null;
        if (! is_int($expiry) || $expiry < 60 || $expiry > 5400000 || strtolower((string) ($response['token_type'] ?? '')) !== 'bearer') {
            throw new SocialFailure('invalid_provider_grant');
        }

        return ['access_token' => $this->token($response['access_token'] ?? null), 'expires_at' => now()->timestamp + $expiry, 'issued_at' => now()->timestamp];
    }

    protected function grant(string $id, string $name, array $credentials, int $expiry): array
    {
        if ($expiry <= now()->timestamp) {
            throw new SocialFailure('credential_expired');
        }

        return ['remote_key' => $id, 'name' => $name, 'credentials' => $credentials, 'permissions' => $this->scopes(), 'expires_at' => Carbon::createFromTimestampUTC($expiry)];
    }

    protected function id(mixed $value, bool $uncertain = false): string
    {
        if ((! is_int($value) && ! is_string($value)) || ! preg_match('/^[0-9]{1,30}$/D', (string) $value)) {
            throw new SocialFailure($uncertain ? 'invalid_publication_receipt' : 'invalid_provider_identifier', uncertain: $uncertain);
        }

        return (string) $value;
    }

    protected function token(mixed $value): string
    {
        if (! is_string($value) || ! preg_match('/^[\x21-\x7e]{1,4096}$/D', $value)) {
            throw new SocialFailure('invalid_credential');
        }

        return $value;
    }

    private function edge(SocialAccount $account, int $index): string
    {
        return $this->apiVersion().'/'.$this->id($account->remote_account_key).'/'.$this->edges()[$index];
    }
}
