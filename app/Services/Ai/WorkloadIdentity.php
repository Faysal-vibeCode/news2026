<?php

namespace App\Services\Ai;

use App\Exceptions\AiOperationException;
use App\Models\AiProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class WorkloadIdentity
{
    public const PROVIDERS = ['openai', 'anthropic'];

    public function available(string $provider): bool
    {
        if (! in_array($provider, self::PROVIDERS, true) || config('ai.'.$provider.'_workload.enabled') !== true || $this->tokenPath($provider) === null) {
            return false;
        }
        $settings = $this->exchangeSettings($provider);
        foreach ($settings as $value) {
            if (! is_string($value) || ! preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $value)) {
                return false;
            }
        }

        return $provider !== 'anthropic' || preg_match('/^fdrl_[A-Za-z0-9]+$/D', $settings['federation_rule_id'])
            && preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/iD', $settings['organization_id'])
            && (! isset($settings['workspace_id']) || preg_match('/^wrkspc_[A-Za-z0-9]+$/D', $settings['workspace_id']))
            && (! isset($settings['service_account_id']) || preg_match('/^svac_[A-Za-z0-9]+$/D', $settings['service_account_id']));
    }

    public function identity(string $provider): array
    {
        return array_values($this->exchangeSettings($provider) + [
            'subject_token_file' => config('ai.'.$provider.'_workload.subject_token_file'),
        ]);
    }

    private function exchangeSettings(string $provider): array
    {
        $settings = config('ai.'.$provider.'_workload', []);
        if ($provider === 'openai') {
            return [
                'identity_provider_id' => $settings['identity_provider_id'] ?? null,
                'service_account_id' => $settings['service_account_id'] ?? null,
            ];
        }

        return [
            'federation_rule_id' => $settings['federation_rule_id'] ?? null,
            'organization_id' => $settings['organization_id'] ?? null,
        ] + array_filter(array_intersect_key($settings, ['service_account_id' => true, 'workspace_id' => true]), fn ($value) => $value !== null && $value !== '');
    }

    public function accessToken(AiProvider $provider, AiTransport $transport): string
    {
        $providerKey = $provider->provider_key;
        if (! $this->available($providerKey)) {
            throw new AiOperationException('WORKLOAD IDENTITY UNAVAILABLE');
        }
        $key = $this->key($provider);
        if ($cached = $this->cached($key)) {
            return $cached;
        }

        try {
            return Cache::lock($key.':exchange', 20)->block(3, function () use ($transport, $key, $providerKey): string {
                if ($cached = $this->cached($key)) {
                    return $cached;
                }
                $subjectPath = $this->tokenPath($providerKey);
                $subject = $subjectPath === null ? false : @file_get_contents($subjectPath, false, null, 0, 16385);
                if (! is_string($subject) || strlen($subject) > 16384 || ! preg_match('/^[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+){2}$/D', trim($subject))) {
                    throw new AiOperationException('INVALID WORKLOAD SUBJECT TOKEN');
                }
                $grant = $providerKey === 'openai' ? [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:token-exchange',
                    'subject_token_type' => 'urn:ietf:params:oauth:token-type:jwt',
                    'subject_token' => trim($subject),
                ] : [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => trim($subject),
                ];
                $response = $transport->exchangeWorkloadToken($providerKey, $grant + $this->exchangeSettings($providerKey));
                $token = $response['access_token'] ?? null;
                $lifetime = $response['expires_in'] ?? null;
                if (! is_string($token) || strlen($token) > 8192 || ! preg_match('#^[A-Za-z0-9._~+/-]+=*$#D', $token)
                    || ! is_int($lifetime) || $lifetime < 1 || $lifetime > 3600 || ! is_string($response['token_type'] ?? null)
                    || strcasecmp($response['token_type'], 'Bearer') !== 0
                    || ($providerKey === 'openai' && ($response['issued_token_type'] ?? '') !== 'urn:ietf:params:oauth:token-type:access_token')) {
                    throw new AiOperationException('INVALID WORKLOAD TOKEN RESPONSE');
                }

                if ($lifetime > 60) {
                    Cache::put($key, Crypt::encryptString($token), $lifetime - 60);
                }

                return $token;
            });
        } catch (LockTimeoutException) {
            throw new AiOperationException('WORKLOAD TOKEN EXCHANGE BUSY');
        }
    }

    public function forget(AiProvider $provider): void
    {
        Cache::forget($this->key($provider));
    }

    private function key(AiProvider $provider): string
    {
        return 'ai:workload:'.hash('sha256', json_encode([$provider->provider_key, $provider->id, $provider->lock_version, $this->identity($provider->provider_key)], JSON_THROW_ON_ERROR));
    }

    private function cached(string $key): ?string
    {
        $value = Cache::get($key);
        if (! is_string($value)) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return null;
        }
    }

    private function tokenPath(string $provider): ?string
    {
        return self::privateTokenPath(config('ai.'.$provider.'_workload.subject_token_file'));
    }

    public static function privateTokenPath(mixed $configured): ?string
    {
        if (! is_string($configured) || str_starts_with($configured, '//') || ! preg_match('#^(?:/[^\0]|[A-Za-z]:[\\\\/])#D', $configured)) {
            return null;
        }
        clearstatcache(true, $configured);
        $path = realpath($configured);
        $public = realpath(public_path());
        if ($path === false || $public === false || ! is_file($path) || ! is_readable($path)) {
            return null;
        }

        return str_starts_with(strtolower($path), strtolower($public.DIRECTORY_SEPARATOR)) ? null : $path;
    }
}
