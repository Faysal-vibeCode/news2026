<?php

namespace Tests\Feature;

use App\Models\AdConfiguration;
use App\Models\AdPlacement;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\Advertising\AdDelivery;
use App\Services\Advertising\AdEditorialReview;
use App\Services\Advertising\AdRegistry;
use App\Services\Advertising\AdSenseServing;
use App\Services\Advertising\AdSettings;
use App\Services\MediaUsageService;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class AdvertisingTest extends TestCase
{
    use RefreshDatabase;

    private const PUBLISHER = 'ca-pub-0000000000000000';

    private User $owner;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('news_app_test', DB::connection()->getDatabaseName());
        $this->assertSame('mysql', DB::connection()->getDriverName());
        Http::preventStrayRequests();
        $this->seed(FoundationReferenceSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->roles()->attach(Role::where('key', 'owner')->firstOrFail()->id);
        $this->category = Category::factory()->create(['slug' => 'qa-ad-catalog', 'is_active' => true]);
    }

    public function test_inventory_and_reports_require_an_active_authorized_admin(): void
    {
        $this->get('/admin/ads')->assertRedirect('/admin/login');
        $editor = User::factory()->create();
        $editorRole = Role::where('key', 'editor')->firstOrFail();
        $editorRole->permissions()->attach(Permission::where('key', 'articles.manage')->sole()->id);
        $editor->roles()->attach($editorRole->id);
        $this->actingAs($editor)->get('/admin/ads/reports')->assertForbidden();
        $this->putJson('/admin/ads/controls', $this->controls())->assertForbidden();
        $this->postJson('/admin/ads/99/archive')->assertForbidden();
        $this->actingAs($this->owner)->get('/admin/ads/create')->assertOk()->assertSee('New advertisement');
        $this->get('/admin/ads/controls')->assertOk()->assertSee('Host gate disabled')->assertDontSee(self::PUBLISHER);
        $report = $this->get('/admin/ads/reports')->assertOk()->assertSee('Impressions, clicks and earnings are unavailable.');
        $this->assertStringContainsString("script-src 'self'", $report->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', $report->headers->get('Cache-Control'));
        $this->assertFalse(app(AdSettings::class)->read()['master']);
        $this->assertDatabaseMissing('settings', ['key' => AdSettings::KEY]);
    }

    public function test_direct_inventory_create_update_version_filter_archive_audit_and_reference_integrity(): void
    {
        $creative = $this->creative();
        $payload = $this->direct($creative);
        $this->actingAs($this->owner)->post('/admin/ads', $payload)->assertRedirect();
        $ad = AdConfiguration::sole();
        $this->assertSame($creative->id, $ad->creative_media_id);
        $this->assertSame(1, $ad->lock_version);
        $this->get('/admin/ads?provider=direct&placement=header_banner&status=on')->assertOk()->assertSee($ad->name);
        $this->get('/admin/ads?provider=adsense')->assertOk()->assertDontSee($ad->name);
        $this->get("/admin/ads/{$ad->id}/preview")->assertOk()->assertSee($creative->original_filename)->assertDontSee($payload['destination'], false);
        $changed = array_replace($payload, ['lock_version' => 1, 'is_active' => 0, 'name' => 'Edited placement']);
        $this->put("/admin/ads/{$ad->id}", $changed)->assertRedirect();
        $this->putJson("/admin/ads/{$ad->id}", $changed)->assertConflict();
        $this->postJson("/admin/ads/{$ad->id}/archive", ['lock_version' => 2])->assertUnprocessable();
        $this->post("/admin/ads/{$ad->id}/archive", ['lock_version' => 2, 'confirm' => 1])->assertRedirect('/admin/ads');
        $this->assertNotNull($ad->fresh()->archived_at);
        $this->assertFalse($ad->fresh()->is_active);
        $this->assertContains(['type' => 'advertisement creative', 'id' => $ad->id], app(MediaUsageService::class)->references($creative));
        $this->assertSame(['ads.created', 'ads.updated', 'ads.archived'], AuditLog::where('entity_type', 'ad_configuration')->orderBy('id')->pluck('action')->all());
        $this->assertStringNotContainsString($payload['destination'], AuditLog::where('action', 'ads.updated')->sole()->toJson());
        $this->get('/admin/ads/reports')->assertOk()->assertSee('archived');
        $this->expectException(QueryException::class);
        $creative->delete();
    }

    public function test_inventory_rejects_unsupported_providers_placements_and_unsafe_creatives_or_destinations(): void
    {
        $creative = $this->creative();
        $this->actingAs($this->owner);
        $payload = $this->direct($creative);
        foreach ([
            ['provider_key' => 'unknown'], ['ad_placement_id' => $this->placement('interstitial')],
            ['format' => 'popup'], ['frequency_cap_minutes' => 3], ['starts_at' => '2026-02-30T09:00'],
            ['ad_placement_id' => $this->placement('left_sidebar_banner'), 'device_visibility' => 'mobile'],
            ['ad_placement_id' => $this->placement('in_content_banner'), 'pages' => ['home']],
            ['category_id' => $this->category->id, 'pages' => ['home']],
            ['starts_at' => '2026-12-05T09:00', 'ends_at' => '2026-12-05T09:00'],
        ] as $change) {
            $this->postJson('/admin/ads', array_replace($payload, $change))->assertUnprocessable();
        }
        foreach (['javascript:alert(1)', 'http://example.com', 'https://127.0.0.1/a', 'https://%31%32%37.0.0.1/a', 'https://sponsor.example.internal/a', 'https://sponsor.example.com@localhost/a', 'https://sponsor.example.com:8443/'] as $url) {
            $this->postJson('/admin/ads', array_replace($payload, ['destination' => $url]))
                ->assertUnprocessable()->assertJsonValidationErrors('destination');
        }
        $creative->update(['visibility' => 'private']);
        $this->postJson('/admin/ads', $payload)->assertUnprocessable()->assertJsonValidationErrors('creative_media_id');
        $creative->update(['visibility' => 'public', 'mime_type' => 'image/svg+xml']);
        $this->postJson('/admin/ads', $payload)->assertUnprocessable()->assertJsonValidationErrors('creative_media_id');
        $creative->update(['mime_type' => 'image/png', 'processing_status' => 'deleting']);
        $this->postJson('/admin/ads', $payload)->assertUnprocessable()->assertJsonValidationErrors('creative_media_id');
        $this->assertDatabaseCount('ad_configurations', 0);
    }

    public function test_google_import_is_inert_and_permits_only_the_exact_responsive_template(): void
    {
        $this->actingAs($this->owner);
        $this->put('/admin/ads/controls', $this->controls(['publisher' => self::PUBLISHER]))->assertRedirect();
        $registry = app(AdRegistry::class);
        $snippet = $registry->snippet(self::PUBLISHER, '1234567890');
        $payload = $this->google();
        foreach ([
            str_replace('pagead2.googlesyndication.com', 'unknown.example.com', $snippet),
            str_replace('<ins ', '<ins onclick="alert(1)" ', $snippet),
            str_replace('push({})', 'push({});alert(1)', $snippet),
            $snippet.'<iframe src="https://example.com"></iframe>',
            '<?php echo "test"; ?>'.$snippet,
            '{{ config("app.key") }}'.$snippet,
            $registry->snippet('ca-pub-1111111111111111', '1234567890'),
        ] as $invalid) {
            $this->postJson('/admin/ads', array_replace($payload, ['unit' => null, 'snippet' => $invalid]))
                ->assertUnprocessable()->assertJsonValidationErrors('snippet');
        }
        $this->postJson('/admin/ads', array_replace($payload, ['unit' => '99x']))->assertUnprocessable()->assertJsonValidationErrors('unit');
        $this->post('/admin/ads', array_replace($payload, ['unit' => null, 'snippet' => $snippet]))->assertRedirect();
        $ad = AdConfiguration::sole();
        $this->assertSame('1234567890', $ad->slot_identifier);
        $this->assertSame(self::PUBLISHER, $ad->safe_config_json['publisher']);
        $this->assertArrayNotHasKey('snippet', $ad->safe_config_json);
        $this->get("/admin/ads/{$ad->id}/preview")->assertOk()->assertSee($snippet)->assertDontSee($snippet, false);
        $this->get('/admin/ads/controls')->assertSee('Google review and approval pending.');
    }

    public function test_google_seller_and_verification_records_require_independent_authorization_and_safe_input(): void
    {
        $this->actingAs($this->owner);
        $this->get('/ads.txt')->assertNotFound();
        $approved = $this->controls(['publisher' => self::PUBLISHER, 'seller_authorized' => 1, 'verification_authorized' => 1]);
        $this->putJson('/admin/ads/controls', array_replace($approved, ['publisher' => self::PUBLISHER."\ngoogle.com, pub-1, RESELLER"]))
            ->assertUnprocessable()->assertJsonValidationErrors('publisher');
        $this->putJson('/admin/ads/controls', $approved)->assertUnprocessable()->assertJsonValidationErrors('confirm_publisher');
        $this->put('/admin/ads/controls', $approved + ['confirm_publisher' => '1'])->assertRedirect();
        $this->get('/ads.txt')->assertNotFound();
        $this->get('/')->assertDontSee('google-adsense-account', false);
        config(['advertising.isolated' => true]);
        $this->get('/ads.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertContent("google.com, pub-0000000000000000, DIRECT, f08c47fec0942fa0\n");
        $this->get('/')->assertOk()->assertSee('name="google-adsense-account"', false)->assertDontSee('googlesyndication.com', false);
        $this->putJson('/admin/ads/controls', $approved + ['confirm_publisher' => '1'])->assertConflict();
        $this->assertFalse(Setting::where('key', AdSettings::KEY)->sole()->is_public);
        $this->assertDatabaseCount('settings', 1);
    }

    public function test_consent_expiry_withdrawal_and_switch_hierarchy_prevent_public_requests(): void
    {
        [$article, $slug] = $this->article();
        $this->approve($article);
        $path = '/news/'.$slug;
        $this->actingAs($this->owner)->post('/admin/ads', $this->direct($this->creative()))->assertRedirect();
        $this->put('/admin/ads/controls', $this->controls(['master' => 1, 'direct' => 1]))->assertRedirect();
        $allow = 'allow.'.now()->addDays(1)->timestamp;
        $this->withCookie(AdDelivery::COOKIE, $allow)->get($path)->assertOk()->assertDontSee('data-ad-slot', false);
        config(['advertising.isolated' => true]);
        $this->withCookie(AdDelivery::COOKIE, 'allow.'.now()->subSecond()->timestamp)->get($path)->assertOk()->assertDontSee('data-ad-slot', false);
        $this->withCookie(AdDelivery::COOKIE, 'invalid')->get($path)->assertOk()->assertDontSee('data-ad-slot', false);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->withCookie(AdDelivery::COOKIE, $allow)->get($path)->assertOk()
            ->assertSee('data-ad-slot', false)->assertSee('rel="sponsored noopener noreferrer"', false)->assertDontSee('googlesyndication.com', false);
        $this->assertCount(1, array_filter(DB::getQueryLog(), fn (array $query) => str_contains($query['query'], 'ad_configurations')));
        DB::disableQueryLog();
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->post('/advertising-preferences', ['choice' => 'deny'])->assertRedirect('/advertising-preferences')->assertCookie(AdDelivery::COOKIE);
        $this->withCookie(AdDelivery::COOKIE, 'deny.'.now()->addDays(1)->timestamp)->get($path)->assertOk()->assertDontSee('data-ad-slot', false);
        $this->withCookie(AdDelivery::COOKIE, $allow);
        $this->put('/admin/ads/controls', $this->controls(['version' => 1, 'master' => 1, 'direct' => 0]))->assertRedirect();
        $this->get($path)->assertOk()->assertDontSee('advertising.js', false);
        $this->put('/admin/ads/controls', $this->controls(['version' => 2, 'master' => 1, 'direct' => 1, 'placements' => array_fill_keys(array_keys(AdRegistry::PLACEMENTS), 0)]))->assertRedirect();
        $this->get($path)->assertOk()->assertDontSee('advertising.js', false);
        $this->put('/admin/ads/controls', $this->controls(['version' => 3, 'master' => 0, 'direct' => 1]))->assertRedirect();
        $this->get($path)->assertOk()->assertDontSee('advertising.js', false);
    }

    public function test_schedules_conflicts_targets_and_media_changes_are_evaluated_on_every_request(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 5)->setTime(6, 0));
        [$article, $slug] = $this->article();
        $this->approve($article);
        config(['advertising.isolated' => true]);
        $this->actingAs($this->owner);
        $this->put('/admin/ads/controls', $this->controls(['master' => 1, 'direct' => 1]))->assertRedirect();
        $creative = $this->creative();
        $base = $this->direct($creative);
        foreach ([
            ['name' => 'first', 'sponsor' => 'First stable winner', 'starts_at' => '2026-12-05T12:00', 'ends_at' => '2026-12-05T12:30'],
            ['name' => 'tie', 'sponsor' => 'Tied replacement'],
            ['name' => 'future', 'sponsor' => 'Future sponsor', 'priority' => 10, 'starts_at' => '2026-12-05T12:01'],
            ['name' => 'expired', 'sponsor' => 'Expired sponsor', 'priority' => 20, 'ends_at' => '2026-12-05T12:00'],
            ['name' => 'language', 'sponsor' => 'Bangla sponsor', 'priority' => 30, 'locale' => 'bn'],
            ['name' => 'category', 'sponsor' => 'Other desk sponsor', 'priority' => 40, 'category_id' => Category::factory()->create(['is_active' => true])->id],
            ['name' => 'disabled', 'sponsor' => 'Disabled campaign', 'priority' => 90, 'is_active' => 0],
        ] as $data) {
            $this->post('/admin/ads', array_replace($base, $data))->assertRedirect();
        }
        $this->assertSame('06:00', AdConfiguration::where('name', 'first')->sole()->starts_at->format('H:i'));
        $this->withCookie(AdDelivery::COOKIE, 'allow.'.now()->addDay()->timestamp)->get('/news/'.$slug)->assertOk()
            ->assertSee('First stable winner')->assertDontSee('Tied replacement')->assertDontSee('Future sponsor')
            ->assertDontSee('Expired sponsor')->assertDontSee('Bangla sponsor')->assertDontSee('Other desk sponsor')->assertDontSee('Disabled campaign');
        $this->travel(1)->minutes();
        $this->get('/news/'.$slug)->assertSee('Future sponsor')->assertDontSee('First stable winner');
        $creative->update(['rights_status' => 'pending']);
        $this->get('/news/'.$slug)->assertDontSee('data-ad-slot', false);
    }

    public function test_public_ads_require_exact_editorial_copy_and_use_safe_inline_boundaries(): void
    {
        config(['advertising.isolated' => true]);
        [$article, $slug] = $this->article();
        [$thin, $short] = $this->article('<p>Too short.</p>');
        $this->approve($thin);
        $this->actingAs($this->owner);
        $this->put('/admin/ads/controls', $this->controls(['master' => 1, 'direct' => 1]))->assertRedirect();
        $creative = $this->creative();
        $this->post('/admin/ads', array_replace($this->direct($creative), ['ad_placement_id' => $this->placement('in_content_banner')]))->assertRedirect();
        $this->withCookie(AdDelivery::COOKIE, 'allow.'.now()->addDay()->timestamp);
        $path = '/news/'.$slug;
        $this->get($path)->assertOk()->assertDontSee('data-ad-slot', false);
        $this->get('/news/'.$short)->assertOk()->assertDontSee('data-ad-slot', false);
        $this->get('/news/absent')->assertNotFound()->assertDontSee('data-ad-slot', false);
        $this->get('/search?q=unknown')->assertOk()->assertDontSee('data-ad-slot', false);
        $this->get("/admin/news-posts/{$article->id}/preview")->assertOk()->assertDontSee('data-ad-slot', false);
        $fingerprint = app(AdEditorialReview::class)->fingerprint($article);
        $this->get("/admin/ads/review?article_id={$article->id}")->assertOk()->assertSee('On hold');
        $this->post("/admin/ads/review/{$article->id}", ['choice' => 'allow', 'fingerprint' => $fingerprint])->assertRedirect();
        $this->get($path)->assertOk()->assertSeeInOrder(['First substantive paragraph', 'data-ad-slot', 'Second substantive paragraph'], false);
        $article->translations()->update(['headline' => 'Revised since advertising review']);
        $this->get($path)->assertOk()->assertDontSee('data-ad-slot', false);
        $this->postJson("/admin/ads/review/{$article->id}", ['choice' => 'allow', 'fingerprint' => $fingerprint])->assertConflict();
        $article->update(['status' => 'draft']);
        $this->get($path)->assertNotFound();
    }

    public function test_google_fixture_is_validated_and_does_not_render_google_code_or_public_ids(): void
    {
        [$article, $slug] = $this->article();
        $this->approve($article);
        $this->actingAs($this->owner);
        $this->put('/admin/ads/controls', $this->controls(['master' => 1, 'adsense' => 1, 'publisher' => self::PUBLISHER]))->assertRedirect();
        $this->post('/admin/ads', $this->google())->assertRedirect();
        $this->withCookie(AdDelivery::COOKIE, 'allow.'.now()->addDay()->timestamp)->get('/news/'.$slug)->assertDontSee('advertising.js', false);
        config(['advertising.isolated' => true]);
        $this->get('/news/'.$slug)->assertOk()->assertSee('Isolated advertisement fixture')
            ->assertDontSee('googlesyndication.com', false)->assertDontSee(self::PUBLISHER, false)->assertDontSee('<ins', false);
        $this->put('/admin/ads/controls', $this->controls(['version' => 1, 'master' => 1, 'adsense' => 1, 'publisher' => 'ca-pub-1111111111111111']))->assertRedirect();
        $this->get('/news/'.$slug)->assertOk()->assertDontSee('advertising.js', false);
        Http::assertNothingSent();
    }

    public function test_category_and_bengali_targeting_requires_a_substantive_catalog_and_matching_language(): void
    {
        config(['advertising.isolated' => true]);
        $this->actingAs($this->owner);
        $this->put('/admin/ads/controls', $this->controls(['master' => 1, 'direct' => 1, 'catalog_approved' => 1]))->assertRedirect();
        $payload = array_replace($this->direct($this->creative()), [
            'locale' => 'bn', 'category_id' => $this->category->id, 'pages' => ['category.show'],
        ]);
        $this->post('/admin/ads', $payload)->assertRedirect();
        $path = '/category/'.$this->category->slug;
        $this->withCookie(AdDelivery::COOKIE, 'allow.'.now()->addDay()->timestamp)->get($path.'?locale=bn')->assertOk()->assertDontSee('data-ad-slot', false);
        for ($count = 1; $count <= 3; $count++) {
            [$article, $slug] = $this->article();
            $article->translations()->create([
                'locale' => 'bn', 'slug' => $slug, 'headline' => 'প্রকাশিত প্রতিবেদন '.$count,
                'body' => '<p>বিজ্ঞাপন যোগ্যতা যাচাইয়ের প্রতিবেদন।</p>', 'verification_status' => 'verified',
            ]);
        }
        $this->get($path.'?locale=bn')->assertOk()->assertSee('স্পনসর Synthetic sponsor');
        $this->get($path.'?locale=en')->assertOk()->assertDontSee('data-ad-slot', false);
        $this->get('/?locale=bn')->assertOk()->assertDontSee('data-ad-slot', false);
    }

    public function test_inventory_pagination_retains_the_validated_filters(): void
    {
        $placement = $this->placement('header_banner');
        for ($number = 1; $number <= 21; $number++) {
            AdConfiguration::create([
                'name' => "Direct campaign $number", 'provider_key' => 'direct', 'ad_placement_id' => $placement,
                'is_active' => true,
            ]);
        }
        AdConfiguration::create(['name' => 'Google campaign', 'provider_key' => 'adsense', 'ad_placement_id' => $placement]);
        $this->actingAs($this->owner)->get('/admin/ads?provider=direct&status=on')->assertOk()
            ->assertSee('Direct campaign 21')->assertDontSee('Google campaign')->assertDontSee('Direct campaign 1<', false)
            ->assertSee('provider=direct&amp;status=on&amp;page=2', false);
        $this->get('/admin/ads?provider=direct&status=on&page=2')->assertOk()
            ->assertSee('Direct campaign 1')->assertDontSee('Direct campaign 21')->assertDontSee('Google campaign');
    }

    public function test_local_adsense_loader_fixture_uses_nonce_and_never_emits_google_url(): void
    {
        config([
            'advertising.isolated' => true,
            'advertising.adsense_loader_fixture' => true,
            'advertising.adsense_resource_origins' => [
                'frame' => ['https://fixture.example.com'],
                'img' => ['https://fixture.example.com'],
                'connect' => ['https://fixture.example.com'],
            ],
        ]);
        [$article, $slug] = $this->article();
        $this->approve($article);
        $this->actingAs($this->owner);
        $this->put('/admin/ads/controls', $this->controls([
            'master' => 1, 'adsense' => 1, 'publisher' => self::PUBLISHER,
        ]))->assertRedirect();
        $this->post('/admin/ads', $this->google())->assertRedirect();
        $this->get('/news/'.$slug)->assertOk()->assertDontSee('__adsense_fixture.js', false)
            ->assertDontSee('__adsense_consent_fixture.js', false);
        $this->withCookie(AdDelivery::COOKIE, 'allow.'.now()->addDay()->timestamp);
        $response = $this->get('/news/'.$slug)->assertOk()->assertSee('data-google-script="/__adsense_fixture.js"', false)
            ->assertDontSee('googlesyndication.com/pagead/js', false);
        $policy = $response->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'nonce-[^']+' 'strict-dynamic'/", $policy);
        preg_match("/'nonce-([^']+)'/", $policy, $match);
        $response->assertSee('nonce="'.$match[1].'" src="/__adsense_consent_fixture.js"', false);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        config(['advertising.adsense_resource_origins.frame' => ['https://*.example.com']]);
        $this->get('/news/'.$slug)->assertOk()->assertDontSee('__adsense_fixture.js', false)
            ->assertDontSee('__adsense_consent_fixture.js', false);
        config([
            'advertising.adsense_resource_origins.frame' => ['https://fixture.example.com'],
            'advertising.isolated' => false,
        ]);
        $this->get('/news/'.$slug)->assertOk()->assertDontSee('__adsense_fixture.js', false)
            ->assertDontSee('__adsense_consent_fixture.js', false);
        Http::assertNothingSent();
    }

    public function test_adsense_approved_host_still_requires_selected_cmp_and_exact_publisher(): void
    {
        $this->app->instance('env', 'production');
        config([
            'advertising.adsense_serving' => true,
            'advertising.adsense_origin' => 'https://news.example.com',
            'advertising.adsense_publisher' => self::PUBLISHER,
            'advertising.adsense_csp_reviewed' => true,
            'advertising.adsense_resource_origins' => [
                'frame' => ['https://fixture.example.com'],
                'img' => ['https://fixture.example.com'],
                'connect' => ['https://fixture.example.com'],
            ],
        ]);
        try {
            $serving = app(AdSenseServing::class);
            $request = Request::create('https://news.example.com/');
            $this->assertTrue($serving->configured($request));
            $this->assertFalse($serving->allowed($request, self::PUBLISHER));
            $this->assertFalse($serving->configured(Request::create('https://other.example.com/')));
            $this->assertFalse($serving->configured(Request::create('http://news.example.com/')));
        } finally {
            $this->app->instance('env', 'testing');
        }
    }

    private function controls(array $overrides = []): array
    {
        return array_replace([
            'version' => 0, 'master' => 0, 'direct' => 0, 'adsense' => 0, 'catalog_approved' => 0,
            'seller_authorized' => 0, 'verification_authorized' => 0,
            'placements' => array_fill_keys(array_keys(AdRegistry::PLACEMENTS), 1),
        ], $overrides);
    }

    private function direct(Media $media): array
    {
        return [
            'name' => 'Fixture sponsorship', 'provider_key' => 'direct', 'creative_media_id' => $media->id,
            'sponsor' => 'Synthetic sponsor', 'destination' => 'https://example.com/sponsorship',
            'ad_placement_id' => $this->placement('header_banner'), 'is_active' => 1,
            'device_visibility' => 'all', 'priority' => 0, 'pages' => ['news.show'],
        ];
    }

    private function google(): array
    {
        return [
            'name' => 'Fixture responsive unit', 'provider_key' => 'adsense', 'unit' => '1234567890',
            'ad_placement_id' => $this->placement('header_banner'), 'is_active' => 1,
            'device_visibility' => 'all', 'priority' => 0, 'pages' => ['news.show'],
        ];
    }

    private function placement(string $placement): int
    {
        return AdPlacement::where('placement_key', $placement)->sole()->id;
    }

    private function creative(): Media
    {
        Storage::fake('public');
        $media = Media::factory()->create([
            'disk' => 'public', 'visibility' => 'public', 'rights_status' => 'cleared', 'mime_type' => 'image/png',
            'processing_status' => 'ready', 'uploaded_by' => $this->owner->id,
        ]);
        Storage::disk('public')->put($media->storage_key, 'synthetic');

        return $media;
    }

    private function article(?string $body = null): array
    {
        $article = Article::factory()->create([
            'author_id' => $this->owner->id, 'category_id' => $this->category->id,
            'status' => 'published', 'verification_status' => 'verified', 'published_at' => now()->subDay(),
        ]);
        $slug = 'advertising-article-'.$article->id;
        $paragraph = str_repeat('Synthetic editorial evidence for the advertising feature test. ', 5);
        ArticleTranslation::factory()->create([
            'article_id' => $article->id, 'locale' => 'en', 'slug' => $slug, 'headline' => 'Published test article',
            'body' => $body ?? "<p>First substantive paragraph. {$paragraph}</p><p>Second substantive paragraph. {$paragraph}</p>",
            'verification_status' => 'verified', 'robots_index' => true,
        ]);

        return [$article, $slug];
    }

    private function approve(Article $article): void
    {
        $article->advertising_review_hash = app(AdEditorialReview::class)->fingerprint($article->fresh());
        $article->save();
    }
}
