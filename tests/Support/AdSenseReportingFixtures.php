<?php

namespace Tests\Support;

use App\Services\Advertising\Reporting\AdSenseTransport;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class AdSenseReportingFixtures
{
    public const ACCOUNT = 'accounts/pub-0000000000000000';

    public const TOKEN = 'fixture-reporting-access';

    public const REFRESH = 'fixture-reporting-refresh';

    public const AUTHORIZATION_CODE = 'fixture-reporting-authorization';

    public static function install(?callable $override = null, ?string $callback = null): void
    {
        if (! app()->environment(['testing', 'local']) || DB::connection()->getDatabaseName() !== 'news_app_test') {
            throw new \LogicException('AdSense fixtures require the isolated test database.');
        }
        config([
            'advertising.reporting.client_id' => 'test-only-client',
            'advertising.reporting.client_secret' => 'test-only-secret',
            'advertising.reporting.redirect_uri' => $callback ?? route('admin.ads.reporting.callback'),
        ]);
        app()->bind(AdSenseTransport::class, static fn () => new class extends AdSenseTransport
        {
            public function enabled(): bool
            {
                return true;
            }

            public function authorizationUrl(string $state, ?string $verifier): string
            {
                return route('admin.ads.reporting.callback', [
                    'state' => $state,
                    'code' => AdSenseReportingFixtures::AUTHORIZATION_CODE,
                ], absolute: false);
            }
        });
        Http::preventStrayRequests();
        Http::fake(function (Request $request) use ($override) {
            $changed = $override ? $override($request) : null;
            if ($changed !== null) {
                return $changed;
            }
            $url = parse_url($request->url());
            if ($url['host'] === 'oauth2.googleapis.com' && $url['path'] === '/token') {
                return Http::response([
                    'access_token' => self::TOKEN, 'refresh_token' => self::REFRESH,
                    'scope' => AdSenseTransport::SCOPE, 'expires_in' => 3600, 'token_type' => 'Bearer',
                ]);
            }
            if ($url['host'] === 'oauth2.googleapis.com' && $url['path'] === '/revoke') {
                return Http::response([], 200);
            }
            $account = ['name' => self::ACCOUNT, 'timeZone' => ['id' => 'Asia/Dhaka']];
            if ($url['host'] === 'adsense.googleapis.com') {
                return match ($url['path']) {
                    '/v2/accounts' => Http::response(['accounts' => [$account]]),
                    '/v2/'.self::ACCOUNT => Http::response($account),
                    '/v2/'.self::ACCOUNT.'/reports:generate' => Http::response(self::report($url['query'] ?? '')),
                    default => throw new \LogicException('Unexpected AdSense fixture endpoint.'),
                };
            }
            throw new \LogicException('Unexpected external request in the advertising fixture.');
        });
    }

    public static function report(string $query): array
    {
        parse_str($query, $params);
        $readDate = static fn (string $prefix): array => [
            'year' => (int) $params[$prefix.'_year'], 'month' => (int) $params[$prefix.'_month'], 'day' => (int) $params[$prefix.'_day'],
        ];
        $start = $readDate('startDate');

        return [
            'totalMatchedRows' => '2',
            'startDate' => $start,
            'endDate' => $readDate('endDate'),
            'headers' => [
                ['name' => 'DATE', 'type' => 'DIMENSION'],
                ['name' => 'AD_UNIT_ID', 'type' => 'DIMENSION'],
                ['name' => 'IMPRESSIONS', 'type' => 'METRIC_TALLY'],
                ['name' => 'CLICKS', 'type' => 'METRIC_TALLY'],
                ['name' => 'ESTIMATED_EARNINGS', 'type' => 'METRIC_CURRENCY', 'currencyCode' => 'USD'],
            ],
            'rows' => [
                ['cells' => self::row($start, '1234567890', '17', '0', '1.250')],
                ['cells' => self::row($start, '2345678901', '0', '', '0')],
            ],
        ];
    }

    private static function row(array $date, string ...$values): array
    {
        return array_map(fn ($value) => ['value' => $value], [sprintf('%04d-%02d-%02d', $date['year'], $date['month'], $date['day']), ...$values]);
    }
}
