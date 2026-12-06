<?php

namespace App\Services\Ai;

use App\Exceptions\AiOperationException;
use App\Models\AiProvider;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class AiTransport
{
    public function testOnly(): bool
    {
        return app()->environment(['testing', 'local']) && config('ai.allow_test_transport') === true && DB::connection()->getDatabaseName() === 'news_app_test';
    }

    public function allowed(): bool
    {
        return $this->testOnly() || config('ai.live_requests_enabled') === true;
    }

    public function enabled(): void
    {
        if (! $this->allowed()) {
            throw new AiOperationException('LIVE REQUESTS DISABLED');
        }
    }

    public function publicIps(string $host): array
    {
        $records = dns_get_record($host, DNS_A | DNS_AAAA) ?: [];
        $ips = array_values(array_unique(array_filter(array_map(fn ($row) => $row['ip'] ?? $row['ipv6'] ?? null, $records))));
        if (! $ips) {
            throw new AiOperationException('DNS UNAVAILABLE');
        }
        foreach ($ips as $ip) {
            if (! $this->isPublicIp($ip)) {
                throw new AiOperationException('UNSAFE DESTINATION');
            }
        }

        return $ips;
    }

    public function isPublicIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $bytes = array_map('intval', explode('.', $ip));

            return ! ($bytes[0] === 100 && $bytes[1] >= 64 && $bytes[1] <= 127)
                && ! ($bytes[0] === 192 && $bytes[1] === 0 && in_array($bytes[2], [0, 2], true))
                && ! ($bytes[0] === 192 && $bytes[1] === 88 && $bytes[2] === 99)
                && ! ($bytes[0] === 198 && (in_array($bytes[1], [18, 19], true) || $bytes[1] === 51 && $bytes[2] === 100))
                && ! ($bytes[0] === 203 && $bytes[1] === 0 && $bytes[2] === 113);
        }
        // Permit global unicast only; exclude transition, documentation and special-use ranges.
        $packed = inet_pton($ip);

        return $packed !== false && (ord($packed[0]) & 0xE0) === 0x20
            && ! str_starts_with(bin2hex($packed), '20010db8')
            && ! (str_starts_with(bin2hex($packed), '2001') && hexdec(substr(bin2hex($packed), 4, 4)) <= 0x01FF)
            && ! str_starts_with(bin2hex($packed), '2002');
    }

    public function send(AiProvider $provider, string $method, string $path, array $payload = []): array
    {
        $this->enabled();
        $definition = app(ProviderRegistry::class)->definition($provider->provider_key);
        app(ProviderRegistry::class)->validateEndpoint($provider->provider_key, $provider->settings_json['endpoint'] ?? '');
        if (! preg_match('#^/[A-Za-z0-9_./:-]+$#D', $path) || str_contains($path, '..')) {
            throw new AiOperationException('UNSAFE API PATH');
        }
        $auth = $provider->settings_json['auth_method'] ?? 'api_key';
        try {
            $key = match ($auth) {
                'workload_identity' => app(WorkloadIdentity::class)->accessToken($provider, $this),
                ClaudeOAuth::METHOD => app(ClaudeOAuth::class)->accessToken($provider),
                default => $provider->encrypted_credentials['api_key'] ?? null,
            };
        } catch (AiOperationException $error) {
            throw $error;
        } catch (DecryptException) {
            throw new AiOperationException('CREDENTIAL DECRYPTION FAILED');
        }
        $local = $provider->provider_key === 'local';
        if (! $local && (! is_string($key) || $key === '')) {
            throw new AiOperationException('NOT CONFIGURED');
        }
        $limit = $path === '/images/generations' && $this->testOnly() ? 8388608 : config('ai.max_response_bytes');
        if ($path === '/models' && $provider->provider_key === 'openrouter') {
            $limit = 2 * 1024 * 1024;
        }
        $headers = ['Accept' => 'application/json'];
        if ($provider->provider_key === 'gemini') {
            $headers['x-goog-api-key'] = $key;
        } elseif (! $local) {
            $headers['Authorization'] = 'Bearer '.$key;
        }
        if ($provider->provider_key === 'anthropic') {
            $headers['anthropic-version'] = '2026-10-21';
        }

        return $this->requestJson($method, $definition['endpoint'].$path, $headers, $payload, $limit, $provider->timeout_seconds, $local);
    }

    public function exchangeWorkloadToken(string $provider, array $payload): array
    {
        $this->enabled();
        $url = match ($provider) {
            'openai' => 'https://auth.openai.com/oauth/token',
            'anthropic' => 'https://api.anthropic.com/v1/oauth/token',
            default => throw new AiOperationException('WORKLOAD IDENTITY UNAVAILABLE'),
        };
        try {
            $response = $this->requestJson('POST', $url, ['Accept' => 'application/json'], $payload, 32768, 10);
        } catch (AiOperationException $error) {
            if (in_array($error->responseStatus, [400, 422], true)) {
                throw new AiOperationException('WORKLOAD IDENTITY REJECTED', $error->responseStatus);
            }
            if (in_array($error->category, ['RESPONSE TOO LARGE', 'INVALID RESPONSE', 'REDIRECT REJECTED'], true)) {
                throw new AiOperationException('INVALID WORKLOAD TOKEN RESPONSE', $error->responseStatus);
            }

            throw $error;
        }

        return $response['body'];
    }

    public function claudeOAuth(string $operation, array $payload): array
    {
        $this->enabled();
        $url = match ($operation) {
            'par' => 'https://auth.claude.com/v1/oauth/par',
            'token' => 'https://auth.claude.com/v1/oauth/token',
            'revoke' => 'https://auth.claude.com/v1/oauth/revoke',
            default => throw new AiOperationException('UNSUPPORTED OAUTH OPERATION'),
        };

        return $this->requestJson('POST', $url, ['Accept' => 'application/json'], $payload, 32768, 10)['body'];
    }

    private function requestJson(string $method, string $url, array $headers, array $payload, int $limit, int $timeout, bool $local = false): array
    {
        $options = ['allow_redirects' => false, 'verify' => true, 'connect_timeout' => 5, 'timeout' => $timeout, 'on_headers' => function ($response) use ($limit): void {
            $length = $response->getHeaderLine('Content-Length');
            if ($length !== '' && (int) $length > $limit) {
                throw new AiOperationException('RESPONSE TOO LARGE');
            }
        }, 'progress' => function ($total, $downloaded) use ($limit): void {
            if ($downloaded > $limit) {
                throw new AiOperationException('RESPONSE TOO LARGE');
            }
        }];
        if ($local) {
            $options['curl'] = [CURLOPT_PROXY => ''];
        } elseif (! $this->testOnly()) {
            $host = parse_url($url, PHP_URL_HOST);
            $ips = $this->publicIps($host);
            // Pin a validated address for this TLS request; do not resolve the host a second time.
            $ip = $ips[0];
            $options['curl'] = [CURLOPT_RESOLVE => [$host.':443:'.(str_contains($ip, ':') ? '['.$ip.']' : $ip)], CURLOPT_PROXY => ''];
        }
        try {
            $response = Http::withHeaders($headers)->withOptions($options)->send($method, $url, $method === 'GET' ? [] : ['json' => $payload]);
            $status = $response->status();
            if (! $response->successful()) {
                $category = match (true) {
                    $status >= 300 && $status < 400 => 'REDIRECT REJECTED',
                    $status === 401 => 'INVALID CREDENTIALS', $status === 403 => 'ACCESS DENIED', $status === 404 => 'MODEL NOT AVAILABLE',
                    $status === 429 && in_array($response->json('error.code'), ['insufficient_quota', 'quota_exceeded'], true) => 'QUOTA EXCEEDED',
                    $status === 429 => 'RATE LIMITED', $status === 400 || $status === 422 => 'INVALID REQUEST', default => 'PROVIDER UNAVAILABLE',
                };
                throw new AiOperationException($category, $status);
            }
            if (! preg_match('#^application/(?:[a-z0-9.+-]+\+)?json(?:;|$)#i', $response->header('Content-Type')) || strlen($response->body()) > $limit) {
                throw new AiOperationException('INVALID RESPONSE', $status);
            }
            $body = json_decode($response->body(), true, 48, JSON_THROW_ON_ERROR);
            if (! is_array($body)) {
                throw new AiOperationException('INVALID RESPONSE', $status);
            }

            return ['body' => $body, 'status' => $status];
        } catch (AiOperationException $error) {
            throw $error;
        } catch (ConnectionException) {
            // The provider may have processed a timed-out request. Never retry it automatically.
            throw new AiOperationException('CONNECTION TIMEOUT — OUTCOME UNKNOWN');
        } catch (\Throwable) {
            throw new AiOperationException('INVALID RESPONSE OR TRANSPORT FAILURE');
        }
    }
}
