<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\PageStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\DomainConflictException;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Locale;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\LocaleResolverService;
use App\Services\PublicContentResolverService;
use App\Services\SiteConfigurationService;
use App\Support\InputSanitizer;
use App\Support\ReservedRoutes;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Verifies Phase 03 core backend routing, DI, validation, middleware, exceptions, and security (P03-T01..T28).
 */
class CoreBackendFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('news_app_test', DB::connection()->getDatabaseName());
    }

    public function test_p03_t01_to_t04_routes_are_registered_without_duplicate_names_and_enforce_http_methods(): void
    {
        $this->assertTrue(Route::has('home'));
        $this->assertTrue(Route::has('api.v1.system.status'));

        $names = [];
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if ($name !== null) {
                $this->assertNotContains($name, $names, "Duplicate route name detected: {$name}");
                $names[] = $name;
            }
        }

        $this->get('/')->assertStatus(200);
        $this->post('/')->assertStatus(405);

        $this->postJson('/api/v1/system/status')
            ->assertStatus(405)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Method not allowed.');
    }

    public function test_p03_t05_and_t06_services_resolve_via_container_and_public_content_hides_unpublished_records(): void
    {
        $localeResolver = $this->app->make(LocaleResolverService::class);
        $siteConfig = $this->app->make(SiteConfigurationService::class);
        $contentResolver = $this->app->make(PublicContentResolverService::class);
        $auditLogs = $this->app->make(AuditLogService::class);

        $this->assertInstanceOf(LocaleResolverService::class, $localeResolver);
        $this->assertInstanceOf(SiteConfigurationService::class, $siteConfig);
        $this->assertInstanceOf(PublicContentResolverService::class, $contentResolver);
        $this->assertInstanceOf(AuditLogService::class, $auditLogs);

        $en = Locale::factory()->create(['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'is_default' => true]);
        $user = User::factory()->create();
        $category = Category::factory()->create(['is_active' => true]);
        CategoryTranslation::factory()->create(['category_id' => $category->id, 'locale' => $en->code, 'is_active' => true]);

        $draft = Article::factory()->create([
            'author_id' => $user->id,
            'category_id' => $category->id,
            'status' => ArticleStatus::Draft,
            'verification_status' => VerificationStatus::Pending,
        ]);
        ArticleTranslation::factory()->create(['article_id' => $draft->id, 'locale' => $en->code, 'slug' => 'secret-draft']);

        $published = Article::factory()->create([
            'author_id' => $user->id,
            'category_id' => $category->id,
            'status' => ArticleStatus::Published,
            'verification_status' => VerificationStatus::Verified,
            'published_at' => now()->utc(),
        ]);
        ArticleTranslation::factory()->create(['article_id' => $published->id, 'locale' => $en->code, 'slug' => 'public-verified']);

        $draftPage = Page::factory()->create(['route_key' => 'about', 'status' => PageStatus::Draft]);
        PageTranslation::factory()->create(['page_id' => $draftPage->id, 'locale' => $en->code, 'slug' => 'about']);

        $this->assertNull($contentResolver->findPublishedArticleBySlug($en->code, 'secret-draft'));
        ArticleTranslation::where('slug', 'public-verified')->update(['verification_status' => VerificationStatus::Verified]);
        $this->assertNotNull($contentResolver->findPublishedArticleBySlug($en->code, 'public-verified'));
        $this->assertSame(1, $contentResolver->paginatePublishedArticles($en->code, 10)->total());
        $this->assertNull($contentResolver->findPublishedPageByRouteKey('about', $en->code));
        $this->assertCount(1, $contentResolver->activeCategories($en->code));
    }

    public function test_p03_t07_t21_t22_t25_t26_site_config_separates_public_and_private_data_with_cache_invalidation_and_redacted_audit(): void
    {
        $en = Locale::factory()->create(['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'is_default' => true]);
        $siteConfig = $this->app->make(SiteConfigurationService::class);

        $siteConfig->upsertSetting('site.brand_name', 'Verified News Brand', [
            'group' => 'branding',
            'scope_key' => 'global',
            'is_public' => true,
            'is_sensitive' => false,
        ]);

        $siteConfig->upsertSetting('ai.api_secret', 'sk-super-secret-value', [
            'group' => 'ai',
            'scope_key' => 'global',
            'is_public' => false,
            'is_sensitive' => true,
        ]);

        $siteConfig->upsertSetting('ops.internal_flag', 'internal-only', [
            'group' => 'ops',
            'scope_key' => 'global',
            'is_public' => false,
            'is_sensitive' => false,
        ]);

        NavigationItem::create([
            'menu_group' => 'header',
            'locale' => $en->code,
            'label' => 'Latest',
            'route_key' => 'latest-news',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $response = $this->getJson('/api/v1/system/status?locale=EN')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonPath('data.locale.code', 'en')
            ->assertJsonPath('data.public_settings', ['site.brand_name' => 'Verified News Brand'])
            ->assertJsonPath('data.navigation.header.0.label', 'Latest');

        $this->assertArrayNotHasKey('ai.api_secret', $response->json('data.public_settings'));
        $this->assertArrayNotHasKey('ops.internal_flag', $response->json('data.public_settings'));

        // Audit log must redact sensitive setting values
        $secretAudit = AuditLog::where('action', 'setting.upserted')
            ->orderByDesc('id')
            ->get()
            ->first(fn (AuditLog $log): bool => ($log->changes_summary_json['key'] ?? null) === 'ai.api_secret');

        $this->assertNotNull($secretAudit);
        $this->assertSame('[REDACTED]', $secretAudit->changes_summary_json['value']);

        // Updating a public setting invalidates cache and reflects immediately
        $this->assertTrue(Cache::has($siteConfig->publicCacheKey('en')));
        $siteConfig->upsertSetting('site.brand_name', 'Updated News Brand', [
            'group' => 'branding',
            'scope_key' => 'global',
            'is_public' => true,
        ]);
        $this->assertFalse(Cache::has($siteConfig->publicCacheKey('en')));

        $this->getJson('/api/v1/system/status')
            ->assertStatus(200)
            ->assertJsonPath('data.public_settings', ['site.brand_name' => 'Updated News Brand']);
    }

    public function test_p03_t08_t09_t16_t17_t23_request_validation_sanitization_and_reserved_routes(): void
    {
        Locale::factory()->create(['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'is_default' => true]);
        Locale::factory()->create(['code' => 'bn', 'name' => 'Bengali', 'native_name' => 'বাংলা']);

        $this->getJson('/api/v1/system/status?locale=BN')
            ->assertStatus(200)
            ->assertJsonPath('data.locale.code', 'bn');

        $this->getJson('/api/v1/system/status?locale=zz')
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Validation failed.')
            ->assertJsonStructure(['success', 'message', 'errors' => ['locale'], 'request_id']);

        $this->getJson('/api/v1/system/status?locale='.urlencode("' OR 1=1;--"))
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Input normalization & sanitization checks
        $this->assertSame('বাংলা সংবাদ', InputSanitizer::trimNullable("  বাংলা সংবাদ \0 "));
        $this->assertNull(InputSanitizer::normalizeSafeUrl('javascript:alert(1)'));
        $this->assertNull(InputSanitizer::normalizeSafeUrl('//evil.example/phish'));
        $this->assertSame('/privacy-policy', InputSanitizer::normalizeSafeUrl('/privacy-policy'));
        $this->assertSame('https://example.test/news', InputSanitizer::normalizeSafeUrl('https://example.test/news', true, true));

        $cleanHtml = InputSanitizer::sanitizeBasicRichText('<p onclick="alert(1)">বাংলা</p><script>evil()</script><a href="javascript:xss()">link</a>');
        $this->assertStringNotContainsString('<script>', $cleanHtml);
        $this->assertStringNotContainsString('onclick', $cleanHtml);
        $this->assertStringNotContainsString('javascript:', $cleanHtml);
        $this->assertStringContainsString('<p>বাংলা</p>', $cleanHtml);

        $this->assertTrue(ReservedRoutes::isReserved('admin'));
        $this->assertTrue(ReservedRoutes::isReserved('/api/v1'));
        $this->assertFalse(ReservedRoutes::isReserved('about-us'));
    }

    public function test_public_bundle_rotates_after_commit_and_excludes_formerly_public_values(): void
    {
        Locale::factory()->create(['code' => 'en', 'is_default' => true]);
        Locale::factory()->create(['code' => 'bn', 'is_default' => false]);
        $site = app(SiteConfigurationService::class);
        $metadata = ['locale' => 'en', 'is_public' => true];
        $site->upsertSetting('site.tagline', 'Public synthetic tagline', $metadata);
        $old = $site->getPublicBundle('en');
        $site->getPublicBundle('bn');
        $oldKey = $site->publicCacheKey('en');
        $bnKey = $site->publicCacheKey('bn');
        $this->assertSame('Public synthetic tagline', $old['settings']['site.tagline']);

        DB::beginTransaction();
        try {
            $site->upsertSetting('site.tagline', 'Discarded fixture change', $metadata);
            $this->assertSame($oldKey, $site->publicCacheKey('en'));
        } finally {
            DB::rollBack();
        }
        $this->assertSame($oldKey, $site->publicCacheKey('en'));
        $this->assertSame('Public synthetic tagline', $site->getPublicBundle('en')['settings']['site.tagline']);

        $site->upsertSetting('site.tagline', 'Private synthetic tagline', ['locale' => 'en', 'is_public' => false, 'is_sensitive' => true]);
        $this->assertNotSame($oldKey, $site->publicCacheKey('en'));
        $this->assertSame($bnKey, $site->publicCacheKey('bn'));
        $this->assertFalse(Cache::has($oldKey));
        Cache::put($oldKey, $old, 60);
        $this->assertArrayNotHasKey('site.tagline', $site->getPublicBundle('en')['settings']);
        $this->getJson('/api/v1/system/status?locale=en')->assertOk()
            ->assertDontSee('Public synthetic tagline')->assertDontSee('Private synthetic tagline');
    }

    public function test_moving_navigation_invalidates_both_locale_generations(): void
    {
        Locale::factory()->create(['code' => 'en', 'is_default' => true]);
        Locale::factory()->create(['code' => 'bn', 'is_default' => false]);
        $site = app(SiteConfigurationService::class);
        $item = NavigationItem::create([
            'menu_group' => 'header', 'locale' => 'en', 'label' => 'Synthetic menu', 'route_key' => 'all-news',
            'sort_order' => 1, 'is_enabled' => true,
        ]);
        $this->assertSame('Synthetic menu', $site->getPublicBundle('en')['navigation']['header'][0]['label']);
        $this->assertSame([], $site->getPublicBundle('bn')['navigation']);
        $item->update(['locale' => 'bn']);
        $this->assertSame([], $site->getPublicBundle('en')['navigation']);
        $this->assertSame('Synthetic menu', $site->getPublicBundle('bn')['navigation']['header'][0]['label']);
    }

    public function test_public_cache_generation_eviction_cannot_restore_an_obsolete_bundle(): void
    {
        Locale::factory()->create(['code' => 'en', 'is_default' => true]);
        $site = app(SiteConfigurationService::class);
        $site->upsertSetting('site.tagline', 'Previously public fixture', ['locale' => 'en', 'is_public' => true]);
        $previous = $site->getPublicBundle('en');
        $oldKey = $site->publicCacheKey('en');
        $site->upsertSetting('site.tagline', 'Now private fixture', ['locale' => 'en', 'is_public' => false, 'is_sensitive' => true]);
        $newKey = $site->publicCacheKey('en');

        Cache::put('site_config:en:public:initial', $previous, 900);
        Cache::put($oldKey, $previous, 900);
        Cache::forget('site_config:en:public:generation');

        $this->assertArrayNotHasKey('site.tagline', $site->getPublicBundle('en')['settings']);
        $recreatedKey = $site->publicCacheKey('en');
        $this->assertNotContains($recreatedKey, [$oldKey, $newKey, 'site_config:en:public:initial']);
        $this->assertTrue(Cache::has($recreatedKey));

        $this->travel(61)->minutes();
        try {
            Cache::put($recreatedKey, $previous, 900);
            $this->assertArrayNotHasKey('site.tagline', $site->getPublicBundle('en')['settings']);
            $this->assertNotSame($recreatedKey, $site->publicCacheKey('en'));
        } finally {
            $this->travelBack();
        }
    }

    public function test_public_bundle_reads_database_when_cache_backend_read_fails(): void
    {
        Locale::factory()->create(['code' => 'en', 'is_default' => true]);
        $site = app(SiteConfigurationService::class);
        $site->upsertSetting('site.tagline', 'Public fixture from database', ['locale' => 'en', 'is_public' => true]);
        $site->upsertSetting('site.private_probe', 'Private fixture from database', ['locale' => 'en', 'is_sensitive' => true]);
        Exceptions::fake();
        Cache::shouldReceive('get')->once()->with('site_config:en:public:generation')
            ->andThrow(new \RuntimeException('Synthetic cache unavailable'));

        $settings = $site->getPublicBundle('en')['settings'];

        $this->assertSame('Public fixture from database', $settings['site.tagline']);
        $this->assertArrayNotHasKey('site.private_probe', $settings);
        Exceptions::assertReported(\RuntimeException::class);
    }

    public function test_p03_t12_and_t13_middleware_security_headers_correlation_id_and_no_exposed_admin_routes(): void
    {
        Locale::factory()->create(['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'is_default' => true]);

        $validUuid = (string) Str::uuid();
        $webResponse = $this->withHeaders(['X-Request-ID' => $validUuid])->get('/');

        $webResponse->assertStatus(200);
        $webResponse->assertHeader('X-Request-ID', $validUuid);
        $webResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $webResponse->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $webResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Malformed incoming X-Request-ID must be replaced with a generated UUID
        $apiResponse = $this->withHeaders(['X-Request-ID' => 'not-a-uuid-injection'])
            ->getJson('/api/v1/system/status');

        $apiResponse->assertStatus(200);
        $returnedId = (string) $apiResponse->headers->get('X-Request-ID');
        $this->assertTrue(Str::isUuid($returnedId));
        $this->assertNotSame('not-a-uuid-injection', $returnedId);
        $this->assertStringContainsString('no-store', (string) $apiResponse->headers->get('Cache-Control'));

        // Unauthenticated /admin redirects to login (JSON -> 401); unimplemented CMS admin endpoints remain 404
        $this->get('/admin')
            ->assertRedirect('/admin/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->getJson('/admin')->assertStatus(401);
        $this->get('/admin/pages')->assertRedirect('/admin/login');
        $this->post('/admin/news-posts')->assertRedirect('/admin/login');
        $this->getJson('/admin/news-posts')->assertUnauthorized();
        $this->getJson('/api/v1/admin/settings')
            ->assertStatus(404)
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_p03_t15_t18_t19_exception_rendering_returns_safe_json_without_leaking_sql_or_traces(): void
    {
        Route::get('/api/v1/_test-conflict', function (): void {
            throw new DomainConflictException('Stale revision conflict.');
        });

        Route::get('/api/v1/_test-db-error', function (): void {
            throw new QueryException('mysql', 'SELECT * FROM secret_table', [], new \RuntimeException('SQLSTATE[42S02] Base table not found'));
        });

        $this->getJson('/api/v1/non-existent-endpoint')
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Resource not found.');

        $this->getJson('/api/v1/_test-conflict')
            ->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Stale revision conflict.');

        $dbErrorResp = $this->getJson('/api/v1/_test-db-error');
        $dbErrorResp->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Database service temporarily unavailable.');
        $this->assertStringNotContainsString('SQLSTATE', (string) $dbErrorResp->getContent());
        $this->assertStringNotContainsString('secret_table', (string) $dbErrorResp->getContent());
    }

    public function test_p03_t24_rate_limiter_enforces_api_public_limit(): void
    {
        Locale::factory()->create(['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'is_default' => true]);

        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/system/status')->assertStatus(200);
        }

        $this->getJson('/api/v1/system/status')
            ->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Too many requests. Please try again later.');
    }
}
