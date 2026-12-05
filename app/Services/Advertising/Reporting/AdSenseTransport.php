<?php

namespace App\Services\Advertising\Reporting;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class AdSenseTransport
{
    public const SCOPE = 'https://www.googleapis.com/auth/adsense.readonly';

    private const AUTH = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN = 'https://oauth2.googleapis.com/token';

    private const REVOKE = 'https://oauth2.googleapis.com/revoke';

    private const API = 'https://adsense.googleapis.com/v2/';

    public function enabled(): bool
    {
        $redirect = config('advertising.reporting.redirect_uri');
        $parts = is_string($redirect) ? parse_url($redirect) : false;

        return ! app()->environment(['local', 'testing'])
            && config('advertising.reporting.enabled') === true
            && filled(config('advertising.reporting.client_id'))
            && filled(config('advertising.reporting.client_secret'))
            && is_array($parts)
            && ($parts['scheme'] ?? '') === 'https'
            && isset($parts['host'])
            && ! array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($parts))
            && $redirect === route('admin.ads.reporting.callback');
    }

    public function authorizationUrl(string $state, ?string $verifier): string
    {
        $this->assertEnabled();
        $params = [
            'client_id' => config('advertising.reporting.client_id'),
            'redirect_uri' => config('advertising.reporting.redirect_uri'),
            'response_type' => 'code', 'scope' => self::SCOPE, 'state' => $state,
            'access_type' => 'offline', 'prompt' => 'consent', 'include_granted_scopes' => 'false',
        ];
        if ($verifier !== null) {
            $params['code_challenge'] = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
            $params['code_challenge_method'] = 'S256';
        }

        return self::AUTH.'?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public function exchange(string $code, ?string $verifier): array
    {
        $params = [
            'grant_type' => 'authorization_code', 'code' => $code,
            'redirect_uri' => config('advertising.reporting.redirect_uri'),
        ];
        if ($verifier !== null) {
            $params['code_verifier'] = $verifier;
        }

        return $this->token($params);
    }

    public function refresh(string $refresh): array
    {
        return $this->token(['grant_type' => 'refresh_token', 'refresh_token' => $refresh]);
    }

    public function revoke(string $token): void
    {
        $this->assertEnabled();
        $this->response(fn () => $this->client()->asForm()->post(self::REVOKE, ['token' => $token]));
    }

    public function accounts(string $token, ?string $pageToken): array
    {
        return $this->get('accounts', $token, array_filter(['pageSize' => 50, 'pageToken' => $pageToken]));
    }

    public function account(string $resource, string $token): array
    {
        return $this->get($this->resource($resource), $token);
    }

    public function report(string $resource, string $token, string $start, string $end): array
    {
        $query = [
            'dateRange' => 'CUSTOM', 'reportingTimeZone' => 'ACCOUNT_TIME_ZONE', 'limit' => AdSenseReport::MAX_ROWS,
            'startDate.year' => substr($start, 0, 4), 'startDate.month' => substr($start, 5, 2), 'startDate.day' => substr($start, 8, 2),
            'endDate.year' => substr($end, 0, 4), 'endDate.month' => substr($end, 5, 2), 'endDate.day' => substr($end, 8, 2),
        ];
        $encoded = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        foreach (AdSenseReport::DIMENSIONS as $dimension) {
            $encoded .= '&dimensions='.$dimension;
        }
        foreach (AdSenseReport::METRICS as $metric) {
            $encoded .= '&metrics='.$metric;
        }

        return $this->get($this->resource($resource).'/reports:generate?'.$encoded, $token);
    }

    private function resource(string $value): string
    {
        if (! preg_match('/\Aaccounts\/pub-[0-9]{1,24}\z/', $value)) {
            throw new ReportingFailure('invalid_account');
        }

        return $value;
    }

    private function token(array $params): array
    {
        $this->assertEnabled();
        $data = $params + [
            'client_id' => config('advertising.reporting.client_id'),
            'client_secret' => config('advertising.reporting.client_secret'),
        ];

        return $this->json($this->response(fn () => $this->client()->asForm()->post(self::TOKEN, $data)));
    }

    private function get(string $path, string $token, array $query = []): array
    {
        $this->assertEnabled();

        return $this->json($this->response(fn () => $this->client()->withToken($token)->get(self::API.$path, $query ?: null)));
    }

    private const MAX_BYTES = 1048576;

    private function client()
    {
        return Http::acceptJson()
            ->connectTimeout(2)
            ->timeout(8)
            ->withoutRedirecting()
            ->withOptions([
                'verify' => true,
                'proxy' => '',
                'on_headers' => static function ($response): void {
                    $length = $response->getHeaderLine('Content-Length');
                    if ($length !== '' && (int) $length > self::MAX_BYTES) {
                        throw new ReportingFailure('provider_rejected');
                    }
                },
                'progress' => static function ($total, $received): void {
                    if ($received > self::MAX_BYTES) {
                        throw new ReportingFailure('provider_rejected');
                    }
                },
            ]);
    }

    private function response(callable $send): Response
    {
        try {
            $response = $send();
        } catch (ConnectionException) {
            throw new ReportingFailure('provider_unreachable');
        }
        if ($response->status() === 429 || ($response->status() === 403 && in_array(
            data_get($response->json(), 'error.errors.0.reason'), ['rateLimitExceeded', 'userRateLimitExceeded', 'quotaExceeded'], true
        ))) {
            $retry = $response->header('Retry-After');
            $seconds = ctype_digit($retry) ? (int) $retry : ((strtotime($retry) ?: 0) - now()->timestamp);
            throw new ReportingFailure('rate_limited', $seconds > 0 ? max(60, min(86400, $seconds)) : 300);
        }
        if (! $response->successful()) {
            throw new ReportingFailure($response->status() === 401 || $response->json('error') === 'invalid_grant'
                ? 'grant_invalid' : 'provider_rejected');
        }
        $length = $response->header('Content-Length');
        if (($length !== '' && (int) $length > self::MAX_BYTES) || strlen($response->body()) > self::MAX_BYTES) {
            throw new ReportingFailure('provider_rejected');
        }

        return $response;
    }

    private function json(Response $response): array
    {
        $data = $response->json();
        if (! is_array($data)) {
            throw new ReportingFailure('invalid_provider_data');
        }

        return $data;
    }

    private function assertEnabled(): void
    {
        if (! $this->enabled()) {
            throw new ReportingFailure('reporting_disabled');
        }
    }
}
