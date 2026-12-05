<?php

namespace Tests\Feature;

use App\Models\AdSenseConnection;
use App\Models\Role;
use App\Models\User;
use App\Services\Advertising\Reporting\AdSenseTransport;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdSenseReportingFixtures as Fixtures;
use Tests\TestCase;

final class AdSenseReportingTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = '/admin/ads/reporting';

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('news_app_test', DB::connection()->getDatabaseName());
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->seed(FoundationReferenceSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->roles()->attach(Role::where('key', 'owner')->sole()->id);
    }

    public function test_reporting_access_and_off_gates_precede_external_request(): void
    {
        Http::fake();
        $this->get(self::PATH)->assertRedirect('/admin/login');
        $this->actingAs($this->owner)->get(self::PATH)->assertOk()->assertSee('Live reporting access is disabled');
        $this->post(self::PATH.'/connect', ['confirm' => '1'])->assertSessionHasErrors('adsense');
        $this->get(self::PATH.'/callback?state='.str_repeat('a', 64).'&code=test')->assertRedirect(self::PATH);
        Http::assertNothingSent();
        $this->assertDatabaseCount('adsense_oauth_attempts', 0);
    }

    public function test_state_pkce_scope_encryption_account_selection_and_replay(): void
    {
        Fixtures::install();
        $this->actingAs($this->owner);
        [$state, $fixtureCallback] = $this->start();
        $attempt = DB::table('adsense_oauth_attempts')->sole();
        $this->assertSame(hash('sha256', $state), $attempt->state_hash);
        $verifier = Crypt::decryptString($attempt->verifier);
        $this->assertStringNotContainsString($verifier, $attempt->verifier);

        $transport = new class extends AdSenseTransport
        {
            public function enabled(): bool
            {
                return true;
            }
        };
        $providerUrl = $transport->authorizationUrl($state, $verifier);
        $this->assertSame('https://accounts.google.com/o/oauth2/v2/auth', explode('?', $providerUrl, 2)[0]);
        parse_str(parse_url($providerUrl, PHP_URL_QUERY), $params);
        $this->assertSame($state, $params['state']);
        $this->assertSame('S256', $params['code_challenge_method']);
        $this->assertSame(AdSenseTransport::SCOPE, $params['scope']);
        $this->assertSame(route('admin.ads.reporting.callback'), $params['redirect_uri']);
        $this->get(self::PATH.'/callback?state='.str_repeat('0', 64).'&code=authorization-code')
            ->assertSessionHasErrors('adsense');
        Http::assertNothingSent();
        $this->get($fixtureCallback)->assertRedirect(self::PATH);
        Http::assertSent(function (Request $request) use ($params): bool {
            $verifier = $request['code_verifier'] ?? null;

            return ($request['code'] ?? null) === Fixtures::AUTHORIZATION_CODE
                && is_string($verifier)
                && $params['code_challenge'] === rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        });
        $this->assertDatabaseCount('adsense_oauth_attempts', 0);
        $this->assertStringNotContainsString(Fixtures::REFRESH, DB::table('adsense_connections')->sole()->credentials);
        $this->assertArrayNotHasKey('credentials', AdSenseConnection::sole()->toArray());
        $this->get(self::PATH)->assertSee('Verified reporting account')->assertDontSee(Fixtures::TOKEN);
        $this->get(self::PATH.'/callback?state='.$state.'&code=replay')->assertSessionHasErrors('adsense');
        $this->post(self::PATH.'/select', ['account' => 'accounts/pub-123'])->assertSessionHasErrors('adsense');
        $this->post(self::PATH.'/select', ['account' => Fixtures::ACCOUNT])->assertRedirect(self::PATH);
        $this->assertDatabaseHas('adsense_connections', ['state' => 'connected', 'reporting_timezone' => 'Asia/Dhaka']);
    }

    public function test_expired_or_cross_session_state_and_overbroad_scope_never_store_a_grant(): void
    {
        Fixtures::install(fn (Request $r) => str_ends_with($r->url(), '/token') ? Http::response([
            'access_token' => Fixtures::TOKEN, 'refresh_token' => Fixtures::REFRESH,
            'scope' => AdSenseTransport::SCOPE.' https://www.googleapis.com/auth/adsense', 'expires_in' => 3600, 'token_type' => 'Bearer',
        ]) : null);
        $this->actingAs($this->owner);
        [$state] = $this->start();
        DB::table('adsense_oauth_attempts')->update(['session_hash' => hash('sha256', 'different-session')]);
        $this->get(self::PATH.'/callback?state='.$state.'&code=test')->assertSessionHasErrors('adsense');
        [$state] = $this->start();
        DB::table('adsense_oauth_attempts')->update(['expires_at' => now()->subSecond()]);
        $this->get(self::PATH.'/callback?state='.$state.'&code=test')->assertSessionHasErrors('adsense');
        Http::assertNothingSent();
        [$state] = $this->start();
        $this->get(self::PATH.'/callback?state='.$state.'&code=test')->assertSessionHasErrors('adsense');
        $this->assertDatabaseCount('adsense_connections', 0);
        $this->assertDatabaseCount('adsense_oauth_attempts', 0);
    }

    public function test_reports_preserve_null_zero_currency_timezone_and_account_isolation(): void
    {
        Fixtures::install();
        $this->connected();
        $range = $this->range();
        $this->post(self::PATH.'/sync', $range)->assertRedirect(self::PATH);
        $this->post(self::PATH.'/sync', $range)->assertRedirect(self::PATH);
        $this->assertDatabaseCount('adsense_report_rows', 2);
        $this->assertDatabaseCount('adsense_report_runs', 2);
        $this->assertDatabaseHas('adsense_report_rows', ['unit' => '1234567890', 'clicks' => 0, 'currency' => 'USD', 'estimated_earnings' => '1.250']);
        $this->assertDatabaseHas('adsense_report_rows', ['unit' => '2345678901', 'clicks' => null, 'impressions' => 0, 'reporting_timezone' => 'Asia/Dhaka']);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'dimensions=DATE&dimensions=AD_UNIT_ID')
            && str_contains($r->url(), 'metrics=IMPRESSIONS&metrics=CLICKS&metrics=ESTIMATED_EARNINGS')
            && $r->hasHeader('Authorization', 'Bearer '.Fixtures::TOKEN));
        $this->get(self::PATH.'?unit=1234567890')->assertSee('USD')->assertSee('1234567890')->assertDontSee('2345678901');
        $second = User::factory()->create();
        $second->roles()->attach(Role::where('key', 'owner')->sole()->id);
        $this->actingAs($second)->get(self::PATH)->assertOk()->assertDontSee('1234567890')->assertDontSee(Fixtures::ACCOUNT);
    }

    public function test_sync_failure_validation_backoff_and_refresh_preserve_historical_rows(): void
    {
        $mode = 'initial';
        Fixtures::install(function (Request $request) use (&$mode) {
            if (str_ends_with($request->url(), '/token') && ($request['grant_type'] ?? '') === 'refresh_token') {
                return Http::response(['access_token' => 'updated-fixture-access', 'expires_in' => 3600, 'token_type' => 'Bearer']);
            }
            if (str_contains($request->url(), '/reports:generate?')) {
                if ($mode === 'throttle') {
                    return Http::response([], 429, ['Retry-After' => '120']);
                }
                if ($mode === 'truncated') {
                    $report = Fixtures::report(parse_url($request->url(), PHP_URL_QUERY));
                    $report['totalMatchedRows'] = '2000';

                    return Http::response($report);
                }
            }

            return null;
        });
        $connection = $this->connected();
        $range = $this->range();
        $this->post(self::PATH.'/sync', $range)->assertRedirect();
        $mode = 'throttle';
        $connection->update(['expires_at' => now()->subSecond()]);
        $this->post(self::PATH.'/sync', $range)->assertSessionHasErrors('adsense');
        $this->assertSame('updated-fixture-access', $connection->fresh()->credentials['access_token']);
        $this->assertSame(Fixtures::REFRESH, $connection->fresh()->credentials['refresh_token']);
        $this->assertDatabaseHas('adsense_report_runs', ['status' => 'failed', 'failure_code' => 'rate_limited']);
        $this->post(self::PATH.'/sync', $range)->assertSessionHasErrors('adsense');
        $this->assertDatabaseCount('adsense_report_runs', 2);
        $connection->update(['retry_at' => now()->subSecond()]);
        $mode = 'truncated';
        $this->post(self::PATH.'/sync', $range)->assertSessionHasErrors('adsense');
        $this->assertDatabaseHas('adsense_report_runs', ['status' => 'failed', 'failure_code' => 'invalid_report']);
        $this->assertDatabaseCount('adsense_report_rows', 2);
        $this->assertDatabaseHas('adsense_report_rows', ['unit' => '1234567890', 'impressions' => 17, 'estimated_earnings' => '1.250']);
    }

    public function test_grant_lock_and_revocation_preserve_synchronized_rows(): void
    {
        Fixtures::install();
        $connection = $this->connected();
        $lock = Cache::lock('adsense-reporting-owner:'.$this->owner->id, 120);
        $this->assertTrue($lock->get());
        try {
            $this->post(self::PATH.'/sync', $this->range())->assertSessionHasErrors('adsense');
            $this->assertDatabaseCount('adsense_report_runs', 0);
        } finally {
            $lock->release();
        }
        $this->post(self::PATH.'/sync', $this->range())->assertRedirect();
        $this->post(self::PATH.'/disconnect', ['confirm' => '1', 'revoke' => '1'])->assertRedirect(self::PATH);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/revoke') && $r['token'] === Fixtures::REFRESH);
        $this->assertNull($connection->fresh()->credentials);
        $this->assertSame('disconnected', $connection->fresh()->state);
        $this->assertDatabaseCount('adsense_report_rows', 2);
        $this->get(self::PATH)->assertSee('Disconnected')->assertSee('1234567890');
    }

    private function connected(): AdSenseConnection
    {
        $this->actingAs($this->owner);

        return AdSenseConnection::create([
            'owner_id' => $this->owner->id, 'state' => 'connected', 'account' => Fixtures::ACCOUNT,
            'reporting_timezone' => 'Asia/Dhaka', 'expires_at' => now()->addHour(),
            'credentials' => ['access_token' => Fixtures::TOKEN, 'refresh_token' => Fixtures::REFRESH],
        ]);
    }

    private function start(): array
    {
        $connect = $this->post(self::PATH.'/connect', ['confirm' => '1'])->assertRedirect(self::PATH.'/authorize');
        $sessionCookie = config('session.cookie');
        $this->withCookie($sessionCookie, $connect->getCookie($sessionCookie)->getValue());
        $response = $this->get(self::PATH.'/authorize')->assertOk()
            ->assertSee('Continue with fixture')->assertDontSee('https://accounts.google.com');
        $url = $response->viewData('authorizationUrl');
        $this->assertMatchesRegularExpression(
            '~\A'.self::PATH.'/callback\?state=([a-f0-9]{64})&code='.Fixtures::AUTHORIZATION_CODE.'\z~',
            $url,
        );
        $response->assertSee('href="'.e($url).'"', escape: false);
        parse_str(parse_url($url, PHP_URL_QUERY), $params);

        return [$params['state'], $url];
    }

    private function range(): array
    {
        return ['start' => now()->subDays(2)->toDateString(), 'end' => now()->subDay()->toDateString()];
    }
}
