<?php

namespace App\Services\Social;

use App\Services\Ai\AiTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

final class SocialTransport
{
    private const HOSTS = [
        'facebook' => 'graph.facebook.com', 'telegram' => 'api.telegram.org', 'x' => 'api.x.com',
        'threads' => 'graph.threads.com', 'instagram' => 'graph.instagram.com',
        'linkedin' => 'api.linkedin.com', 'pinterest' => 'api.pinterest.com',
    ];

    private const AUTH_HOSTS = ['instagram' => 'api.instagram.com', 'linkedin' => 'www.linkedin.com'];

    private const MAX_BYTES = 262144;

    public function isolated(): bool
    {
        return app()->environment(['local', 'testing'])
            && config('social.allow_test_transport') === true
            && DB::connection()->getDatabaseName() === 'news_app_test';
    }

    public function enabled(string $provider): bool
    {
        return isset(self::HOSTS[$provider]) && ($this->isolated()
            || (app()->environment('production') && config('social.live_requests_enabled') === true
                && in_array($provider, config('social.authorized_providers', []), true)));
    }

    public function requireEnabled(string $provider): void
    {
        if (! $this->enabled($provider)) {
            throw new SocialFailure('transport_disabled');
        }
    }

    public function origin(string $key = 'origin'): string
    {
        $origin = rtrim((string) config('social.'.$key), '/');
        if (! preg_match('~^https://([a-z0-9-]+\.)+[a-z0-9-]+$~D', $origin) || filter_var(parse_url($origin, PHP_URL_HOST), FILTER_VALIDATE_IP)) {
            throw new SocialFailure('public_origin_not_configured');
        }

        return $origin;
    }

    /** @return array{body:array,status:int,post_id?:?string} */
    public function request(string $provider, string $method, string $path, array $data = [], ?string $bearer = null, bool $form = false, bool $publishing = false, ?array $basic = null, bool $authHost = false): array
    {
        $this->requireEnabled($provider);
        if (! preg_match('~^/[A-Za-z0-9_./:-]+$~D', $path) || str_contains($path, '..')) {
            throw new SocialFailure('unsafe_provider_path');
        }

        $host = $authHost ? (self::AUTH_HOSTS[$provider] ?? throw new SocialFailure('unsafe_provider_path')) : self::HOSTS[$provider];
        if ($authHost && $bearer !== null) {
            throw new SocialFailure('unsafe_provider_path');
        }
        $options = [
            'allow_redirects' => false, 'verify' => true, 'proxy' => '',
            'connect_timeout' => 4, 'timeout' => 12,
            'on_headers' => static function ($response): void {
                if ((int) $response->getHeaderLine('Content-Length') > self::MAX_BYTES) {
                    throw new SocialFailure('provider_response_too_large');
                }
            },
            'progress' => static function ($total, $received): void {
                if ($received > self::MAX_BYTES) {
                    throw new SocialFailure('provider_response_too_large');
                }
            },
        ];
        if ($this->isolated()) {
            Http::preventStrayRequests();
        } else {
            try {
                $ip = app(AiTransport::class)->publicIps($host)[0];
                $options['curl'] = [CURLOPT_RESOLVE => [$host.':443:'.(str_contains($ip, ':') ? '['.$ip.']' : $ip)], CURLOPT_PROXY => ''];
            } catch (Throwable) {
                throw new SocialFailure('provider_dns_unavailable');
            }
        }
        try {
            $request = Http::acceptJson()->withOptions($options);
            $linkedInPost = $provider === 'linkedin' && ! $authHost && $path === '/rest/posts' && $method === 'POST';
            if ($linkedInPost) {
                $version = config('social.linkedin.version');
                if (! is_string($version) || ! preg_match('/^20[0-9]{2}(?:0[1-9]|1[0-2])$/D', $version)) {
                    throw new SocialFailure('provider_app_not_configured');
                }
                $request->withHeaders(['LinkedIn-Version' => $version, 'X-Restli-Protocol-Version' => '2.0.0']);
            }
            if ($bearer !== null) {
                $request->withToken($bearer);
            }
            if ($basic !== null) {
                $request->withBasicAuth($basic[0], $basic[1]);
            }
            $format = $method === 'GET' ? 'query' : ($form ? 'form_params' : 'json');
            $response = $request->send($method, 'https://'.$host.$path, [$format => $data]);
            $status = $response->status();
            $body = $response->json();
            if ($status === 429 || ($provider === 'telegram' && ($body['error_code'] ?? null) === 429)) {
                $delay = $body['parameters']['retry_after'] ?? $response->header('Retry-After');
                if (is_string($delay) && ! ctype_digit($delay)) {
                    $date = strtotime($delay);
                    $delay = $date === false ? null : max(0, $date - now()->timestamp);
                }
                throw new SocialFailure('rate_limited', $status, is_numeric($delay) ? max(1, (int) $delay) : 60);
            }
            if (! $response->successful()) {
                $reason = match (true) {
                    $status >= 500 => 'provider_unavailable',
                    $status === 401 || ($provider === 'facebook' && ($body['error']['code'] ?? null) === 190) => 'invalid_credential',
                    $status === 403 => 'permission_denied',
                    default => 'provider_rejected',
                };
                throw new SocialFailure($reason, $status, uncertain: $publishing && ($status >= 500 || $status === 408));
            }
            if ($provider === 'x' && $method === 'POST' && $path === '/2/oauth2/revoke' && $response->body() === '') {
                return ['body' => [], 'status' => $status];
            }
            if ($linkedInPost && $status === 201) {
                return ['body' => [], 'status' => $status, 'post_id' => $response->header('x-restli-id')];
            }
            if (! is_array($body) || strlen($response->body()) > self::MAX_BYTES) {
                throw new SocialFailure('invalid_provider_response', $status, uncertain: $publishing);
            }

            return ['body' => $body, 'status' => $status];
        } catch (SocialFailure $error) {
            throw $error;
        } catch (Throwable) {
            // Raw HTTP exceptions can contain the request URL, token or body.
            throw new SocialFailure('transport_outcome_unknown', uncertain: $publishing);
        }
    }
}
