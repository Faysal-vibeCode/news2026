<?php

namespace App\Services\Ai;

use App\Exceptions\AiOperationException;
use App\Exceptions\DomainConflictException;
use App\Models\AiProvider;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\PublicUrl;
use Illuminate\Support\Facades\DB;

final class ClaudeOAuth
{
    public const METHOD = 'claude_oauth';

    public const ISSUER = 'https://identity.anthropic.com/users';

    public function __construct(private readonly AiTransport $transport) {}

    public function available(): bool
    {
        return config('ai.claude_oauth.enabled') === true
            && preg_match('/^clid_[A-Za-z0-9]{8,120}$/D', (string) config('ai.claude_oauth.client_id'))
            && preg_match('/^uprof_[A-Za-z0-9]{8,120}$/D', (string) config('ai.claude_oauth.user_profile_id'))
            && WorkloadIdentity::privateTokenPath(config('ai.claude_oauth.assertion_file')) !== null
            && $this->redirectUri() !== null;
    }

    public function redirectUri(): ?string
    {
        $origin = PublicUrl::origin();
        if ($origin === null || (! str_starts_with($origin, 'https://') && ! (
            app()->environment(['local', 'testing'])
            && in_array(parse_url($origin, PHP_URL_HOST), ['127.0.0.1', 'localhost', '[::1]'], true)
        ))) {
            return null;
        }

        return $origin.route('admin.ai.claude.callback', [], false);
    }

    public function binding(): string
    {
        return hash('sha256', json_encode([
            config('ai.claude_oauth.client_id'), config('ai.claude_oauth.user_profile_id'), $this->redirectUri(),
        ], JSON_THROW_ON_ERROR));
    }

    /** @return array{url: string, expires: int} */
    public function authorization(string $state, string $verifier): array
    {
        $response = $this->exchange('par', [
            'response_type' => 'code',
            'redirect_uri' => $this->redirectUri(),
            'scope' => 'billing:attribution offline_access',
            'connection_type' => 'organization_shared',
            'connection_auth_target' => 'platform',
            'user_profile_id' => config('ai.claude_oauth.user_profile_id'),
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]);
        $uri = $response['request_uri'] ?? null;
        $lifetime = $response['expires_in'] ?? null;
        if (! is_string($uri) || $uri === '' || strlen($uri) > 2048 || preg_match('/[^\x21-\x7e]/', $uri)
            || ! is_int($lifetime) || $lifetime < 1) {
            throw new AiOperationException('INVALID CLAUDE APPROVAL RESPONSE');
        }

        return [
            'url' => 'https://auth.claude.com/oauth/authorize?'.http_build_query([
                'client_id' => config('ai.claude_oauth.client_id'), 'request_uri' => $uri,
            ], '', '&', PHP_QUERY_RFC3986),
            'expires' => now()->timestamp + min($lifetime, 600),
        ];
    }

    public function link(AiProvider $record, int $version, string $code, string $verifier, User $actor): void
    {
        DB::transaction(function () use ($record, $version, $code, $verifier, $actor): void {
            $provider = AiProvider::whereKey($record->id)->lockForUpdate()->firstOrFail();
            if ($provider->lock_version !== $version || ! $this->usesOAuth($provider) || $provider->getRawOriginal('encrypted_credentials')) {
                throw new DomainConflictException('Claude connection settings changed. Reload before linking.');
            }
            $response = $this->exchange('token', [
                'grant_type' => 'authorization_code', 'code' => $code,
                'redirect_uri' => $this->redirectUri(), 'code_verifier' => $verifier,
            ]);
            $connection = $response['connection_id'] ?? null;
            if (! is_string($connection) || ! preg_match('/^ocon_[A-Za-z0-9]{1,128}$/D', $connection)) {
                throw new AiOperationException('INVALID CLAUDE CONNECTION RESPONSE');
            }
            $credentials = $this->tokens($response) + ['connection_id' => $connection, 'binding' => $this->binding()];
            $settings = $provider->settings_json;
            $settings['connection'] = ['status' => 'NOT TESTED'];
            $provider->update(['encrypted_credentials' => $credentials, 'settings_json' => $settings, 'lock_version' => $version + 1]);
            app(AuditLogService::class)->record('ai.claude_organization_linked', 'ai_provider', $provider->id, [], $actor->id);
        });
    }

    public function usesOAuth(AiProvider $provider): bool
    {
        return $provider->provider_key === 'anthropic' && ($provider->settings_json['auth_method'] ?? null) === self::METHOD;
    }

    public function accessToken(AiProvider $record): string
    {
        return DB::transaction(function () use ($record): string {
            $provider = AiProvider::whereKey($record->id)->lockForUpdate()->firstOrFail();
            if ($provider->lock_version !== $record->lock_version || ! $provider->is_active || ! $this->usesOAuth($provider)) {
                throw new AiOperationException('CONFIGURATION CHANGED');
            }
            $credentials = $provider->encrypted_credentials ?? [];
            if (! $this->available() || ($credentials['binding'] ?? '') !== $this->binding()) {
                throw new AiOperationException('CLAUDE ORGANIZATION LINK REQUIRED', 401);
            }
            if (($credentials['expires_at'] ?? 0) > now()->timestamp + 60) {
                return $credentials['access_token'];
            }
            if (($credentials['refresh_expires_at'] ?? 0) <= now()->timestamp) {
                throw new AiOperationException('CLAUDE ORGANIZATION REAUTHORIZATION REQUIRED', 401);
            }

            try {
                $response = $this->exchange('token', [
                    'grant_type' => 'refresh_token', 'refresh_token' => $credentials['refresh_token'],
                ]);
            } catch (AiOperationException $error) {
                if (in_array($error->responseStatus, [400, 401], true)) {
                    throw new AiOperationException('CLAUDE ORGANIZATION REAUTHORIZATION REQUIRED', 401);
                }

                throw $error;
            }
            $renewed = $this->tokens($response) + $credentials;
            $provider->update(['encrypted_credentials' => $renewed]);

            return $renewed['access_token'];
        });
    }

    public function revoke(AiProvider $provider): bool
    {
        if (! $this->usesOAuth($provider) || ! $this->transport->allowed() || ! $this->available()) {
            return false;
        }
        $credentials = $provider->encrypted_credentials ?? [];
        if (($credentials['binding'] ?? '') !== $this->binding()) {
            return false;
        }
        $response = $this->exchange('revoke', ['connection_id' => $credentials['connection_id']]);

        return in_array($credentials['connection_id'], (array) ($response['revoked_connection_ids'] ?? []), true);
    }

    private function exchange(string $operation, array $data): array
    {
        if (! $this->available()) {
            throw new AiOperationException('CLAUDE ORGANIZATION AUTHORIZATION UNAVAILABLE');
        }
        $path = WorkloadIdentity::privateTokenPath(config('ai.claude_oauth.assertion_file'));
        $token = $path === null ? false : @file_get_contents($path, false, null, 0, 16385);
        if (! is_string($token) || strlen($token) > 16384 || ! preg_match('/^[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+){2}$/D', trim($token))) {
            throw new AiOperationException('INVALID CLAUDE CLIENT ASSERTION');
        }

        return $this->transport->claudeOAuth($operation, $data + [
            'client_id' => config('ai.claude_oauth.client_id'),
            'client_assertion_type' => 'urn:ietf:params:oauth:client-assertion-type:jwt-bearer',
            'client_assertion' => trim($token),
        ]);
    }

    private function tokens(#[\SensitiveParameter] array $response): array
    {
        foreach (['access_token', 'refresh_token'] as $field) {
            $token = $response[$field] ?? null;
            if (! is_string($token) || strlen($token) > 8192 || ! preg_match('#^[A-Za-z0-9._~+/-]+=*$#D', $token)) {
                throw new AiOperationException('INVALID CLAUDE TOKEN RESPONSE');
            }
        }
        $lifetime = $response['expires_in'] ?? null;
        $refreshLifetime = $response['refresh_token_expires_in'] ?? null;
        if (! is_int($lifetime) || $lifetime < 1 || $lifetime > 3600 || ! is_int($refreshLifetime) || $refreshLifetime < 1 || $refreshLifetime > 31536000
            || strtolower((string) ($response['token_type'] ?? '')) !== 'bearer' || ($response['scope'] ?? null) !== 'workspace:inference') {
            throw new AiOperationException('INVALID CLAUDE TOKEN RESPONSE');
        }

        return [
            'access_token' => $response['access_token'], 'refresh_token' => $response['refresh_token'],
            'expires_at' => now()->timestamp + $lifetime, 'refresh_expires_at' => now()->timestamp + $refreshLifetime,
        ];
    }
}
