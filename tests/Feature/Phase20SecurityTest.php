<?php

namespace Tests\Feature;

use App\Enums\ArticleContentType;
use App\Enums\ArticleStatus;
use App\Enums\PageStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\AdConfiguration;
use App\Models\AdPlacement;
use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\AutomationRun;
use App\Models\Category;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Permission;
use App\Models\PublicationEvent;
use App\Models\ResearchClaim;
use App\Models\ResearchRequest;
use App\Models\ResearchSource;
use App\Models\RetentionCase;
use App\Models\Role;
use App\Models\SocialAccount;
use App\Models\SocialDelivery;
use App\Models\User;
use App\Services\Advertising\Reporting\AdSenseTransport;
use App\Services\Advertising\Reporting\ReportingFailure;
use App\Services\AuditLogService;
use App\Support\RedirectTarget;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase20SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_redirect_to_sign_in_has_private_no_store_policy(): void
    {
        $response = $this->get('/admin/settings/seo')
            ->assertRedirect(route('admin.login'));

        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
    }

    public function test_status_keeps_its_read_only_contract_without_cross_origin_permissions(): void
    {
        $this->getJson('/api/v1/system/status')
            ->assertOk()
            ->assertJsonPath('data.status', 'ok')
            ->assertHeaderMissing('Access-Control-Allow-Origin');

        $this->getJson('/api/v1/system/status', ['Origin' => 'https://example.invalid'])
            ->assertOk()
            ->assertHeaderMissing('Access-Control-Allow-Origin');

        $this->options('/api/v1/system/status', [], [
            'Origin' => 'https://example.invalid',
            'Access-Control-Request-Method' => 'GET',
        ])
            ->assertNoContent()
            ->assertHeaderMissing('Access-Control-Allow-Origin')
            ->assertHeaderMissing('Access-Control-Allow-Credentials');
    }

    public function test_unused_local_file_serving_routes_are_absent(): void
    {
        $this->assertFalse(Route::has('storage.local'));
        $this->assertFalse(Route::has('storage.local.upload'));
        $this->assertTrue(Route::has('admin.media.preview'));
    }

    public function test_production_configuration_enforces_cookie_flags_and_disables_debug(): void
    {
        $originalEnvironment = $_ENV;
        $originalServer = $_SERVER;
        $settings = [
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'true',
            'SESSION_SECURE_COOKIE' => 'false',
            'SESSION_HTTP_ONLY' => 'false',
        ];

        try {
            $_ENV = $settings + $_ENV;
            $_SERVER = $settings + $_SERVER;

            $app = require config_path('app.php');
            $session = require config_path('session.php');
            $this->assertFalse($app['debug']);
            $this->assertTrue($session['secure']);
            $this->assertTrue($session['http_only']);
        } finally {
            $_ENV = $originalEnvironment;
            $_SERVER = $originalServer;
        }
    }

    public function test_global_baseline_csp_frame_ancestors_and_private_error_cache_headers_are_applied(): void
    {
        $this->seed(FoundationReferenceSeeder::class);

        $public = $this->get('/')->assertOk();
        $publicCsp = (string) $public->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("object-src 'none'", $publicCsp);
        $this->assertStringContainsString("base-uri 'none'", $publicCsp);
        $this->assertStringContainsString("script-src 'self'", $publicCsp);
        $this->assertStringContainsString("frame-src 'none'", $publicCsp);
        $this->assertStringContainsString("frame-ancestors 'self'", $publicCsp);

        $api = $this->getJson('/api/v1/system/status')->assertOk();
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $api->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("object-src 'none'", (string) $api->headers->get('Content-Security-Policy'));

        $adminLogin = $this->get('/admin/login')->assertOk();
        $adminLoginCsp = (string) $adminLogin->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-src 'self'", $adminLoginCsp);
        $this->assertStringContainsString("frame-ancestors 'self'", $adminLoginCsp);
        $this->assertStringContainsString("base-uri 'none'", $adminLoginCsp);

        // Unmatched admin URL must still receive private no-store cache headers & CSP
        $adminMissing = $this->get('/admin/nonexistent-phase20-1')->assertNotFound();
        $this->assertTrue($adminMissing->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($adminMissing->headers->hasCacheControlDirective('private'));
        $adminMissing->assertHeader('Pragma', 'no-cache');
        $adminMissing->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $adminMissing->headers->get('Content-Security-Policy'));

        // Public 404 must not be cached and must exclude indexing
        $publicMissing = $this->get('/nonexistent-phase20-1-page')->assertNotFound();
        $this->assertTrue($publicMissing->headers->hasCacheControlDirective('no-store'));
        $publicMissing->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $publicMissing->headers->get('Content-Security-Policy'));

        // HTTPS R2 public origin is permitted explicitly in img-src, while r2.dev is excluded
        config(['media.public_disk' => 'r2_public', 'filesystems.disks.r2_public.url' => 'https://media.example.test']);
        $withR2 = $this->get('/')->assertOk();
        $this->assertStringContainsString('img-src \'self\' data: https://media.example.test', (string) $withR2->headers->get('Content-Security-Policy'));

        config(['filesystems.disks.r2_public.url' => 'https://pub-abc.r2.dev']);
        $withR2Dev = $this->get('/')->assertOk();
        $this->assertStringNotContainsString('.r2.dev', (string) $withR2Dev->headers->get('Content-Security-Policy'));
    }

    public function test_authorization_denials_are_logged_and_sensitive_keys_are_redacted_and_never_flashed(): void
    {
        $this->seed(FoundationReferenceSeeder::class);

        $editor = $this->createScopedUser('articles.manage', 'scoped-log@example.test');
        Log::spy();

        $this->actingAs($editor)->get('/admin/settings/seo')->assertForbidden();
        $this->actingAs($editor)->getJson('/admin/settings/seo?probe=a%0d%0ab')->assertStatus(403);

        Log::shouldHaveReceived('warning')
            ->withArgs(function (string $message, array $context): bool {
                return $message === 'Authorization denied.'
                    && isset($context['correlation_id'], $context['actor_id'], $context['path'])
                    && ! preg_match('/[\r\n]/', (string) $context['path']);
            })
            ->atLeast()
            ->once();

        // Recursive AuditLogService redaction
        $audit = app(AuditLogService::class)->record('security.redaction_check', 'test', null, [
            'credential' => 'raw-cred-1',
            'credentials' => ['access_token' => 'raw-access', 'refresh_token' => 'raw-refresh'],
            'nested' => [
                'verifier' => 'raw-verifier',
                'client_secret' => 'raw-secret',
                'private_key' => 'raw-priv',
                'safe_field' => 'visible-metadata',
            ],
        ], $editor->id);

        $encoded = json_encode($audit->changes_summary_json, JSON_THROW_ON_ERROR);
        foreach (['raw-cred-1', 'raw-access', 'raw-refresh', 'raw-verifier', 'raw-secret', 'raw-priv'] as $secret) {
            $this->assertStringNotContainsString($secret, $encoded);
        }
        $this->assertStringContainsString('visible-metadata', $encoded);

        // dontFlash rejects sensitive request input keys during real validation failure redirects
        auth()->logout();
        $this->flushSession();
        $this->from('/admin/login')->post('/admin/login', [
            'email' => 'keep@example.test',
            'password' => '',
            'credentials' => 's1',
            'verifier' => 's2',
            'client_secret' => 's3',
            'app_secret' => 's4',
            'access_token' => 's5',
            'refresh_token' => 's6',
            'private_key' => 's7',
        ])->assertRedirect('/admin/login');
        foreach (['credentials', 'verifier', 'client_secret', 'app_secret', 'access_token', 'refresh_token', 'private_key'] as $hiddenKey) {
            $this->assertNull(session()->getOldInput($hiddenKey));
        }
        $this->assertSame('keep@example.test', session()->getOldInput('email'));
    }

    public function test_redirect_target_and_adsense_transport_enforce_strict_authority_and_bounds(): void
    {
        config(['app.url' => 'http://127.0.0.1:8000']);
        $this->assertSame('/admin/news-posts?page=2', RedirectTarget::safeAdminPath('/admin/news-posts?page=2'));
        $this->assertSame('/admin', RedirectTarget::safeAdminPath('http://evil@127.0.0.1:8000/admin/news-posts'));
        $this->assertSame('/admin', RedirectTarget::safeAdminPath('https://127.0.0.1:8000/admin/news-posts'));
        $this->assertSame('/admin', RedirectTarget::safeAdminPath('http://127.0.0.1:9999/admin/news-posts'));
        $this->assertSame('/admin', RedirectTarget::safeAdminPath('//127.0.0.1:8000/admin/news-posts'));

        // AdSense transport enforces bounded responses and disables redirects
        config([
            'advertising.reporting.enabled' => true,
            'advertising.reporting.client_id' => 'client-id',
            'advertising.reporting.client_secret' => 'client-secret',
            'advertising.reporting.redirect_uri' => 'https://example.test/admin/ads/reporting/callback',
        ]);
        $transport = new class extends AdSenseTransport
        {
            public function enabled(): bool
            {
                return true;
            }
        };
        Http::fake(['oauth2.googleapis.com/*' => Http::response(['access_token' => 'ok'], 200, ['Content-Length' => (string) (2 * 1024 * 1024)])]);
        $this->expectException(ReportingFailure::class);
        $transport->exchange('auth-code-1', null);
    }

    public function test_full_administrative_route_authorization_matrix_for_guest_and_scoped_roles(): void
    {
        $this->seed(FoundationReferenceSeeder::class);

        $owner = $this->createOwner('matrix-owner@example.test');
        $articlesOnly = $this->createScopedUser('articles.manage', 'matrix-articles@example.test');

        $category = Category::factory()->create();
        $media = Media::factory()->create(['uploaded_by' => $owner->id]);
        $article = Article::factory()->create(['category_id' => $category->id, 'author_id' => $owner->id, 'featured_media_id' => $media->id, 'status' => ArticleStatus::Draft, 'verification_status' => VerificationStatus::Pending, 'content_type' => ArticleContentType::News]);
        $revision = ArticleRevision::create(['article_id' => $article->id, 'revision_no' => 1, 'snapshot_json' => ['status' => 'draft'], 'created_by' => $owner->id]);
        $article->forceFill(['current_revision_id' => $revision->id])->save();
        $page = Page::factory()->create(['status' => PageStatus::Draft]);
        $nav = NavigationItem::create(['locale' => 'en', 'menu_group' => 'header', 'label' => 'Matrix Nav', 'route_key' => 'home', 'url' => '/', 'sort_order' => 1, 'is_enabled' => true]);
        $provider = AiProvider::factory()->create();
        $aiRun = AiRun::factory()->create(['ai_provider_id' => $provider->id, 'actor_id' => $owner->id]);
        $source = ResearchSource::create(['name' => 'Matrix Source', 'source_type' => 'primary', 'ownership_group' => 'Org', 'feed_url' => 'https://feeds.example.test/rss.xml', 'host' => 'feeds.example.test', 'url_hash' => hash('sha256', 'https://feeds.example.test/rss.xml'), 'rights_notes' => 'Test', 'is_active' => true, 'approved_by' => $owner->id, 'approved_at' => now(), 'lock_version' => 1, 'credibility_json' => ['eligible' => true]]);
        $research = ResearchRequest::create(['actor_id' => $owner->id, 'request_key' => hash('sha256', Str::uuid()), 'topic' => 'Topic', 'locale' => 'en', 'source_snapshot' => []]);
        $claim = ResearchClaim::create(['research_request_id' => $research->id, 'claim_text' => 'Claim text', 'reviewed_by' => $owner->id, 'review_notes' => 'Notes']);
        $automation = AutomationRun::create(['run_key' => hash('sha256', Str::uuid()), 'request_token' => (string) Str::uuid(), 'mode' => 'draft_only', 'actor_id' => $owner->id, 'category_id' => $category->id, 'locale' => 'en', 'configuration_json' => [], 'configuration_hash' => hash('sha256', '{}'), 'history_json' => []]);
        $retention = RetentionCase::create(['article_id' => $article->id, 'article_revision_id' => $revision->id, 'classified_by' => $owner->id, 'origin' => 'fully_ai_generated', 'classification_notes' => 'Note']);
        $account = SocialAccount::factory()->create(['authorized_by' => $owner->id]);
        $event = PublicationEvent::create(['article_id' => $article->id, 'revision_id' => $revision->id, 'event_type' => 'article_published', 'event_key' => 'matrix-event', 'correlation_id' => (string) Str::uuid()]);
        $delivery = SocialDelivery::create(['publication_event_id' => $event->id, 'social_account_id' => $account->id, 'payload_hash' => hash('sha256', 'matrix'), 'status' => 'queued']);
        $placement = AdPlacement::firstOrCreate(['placement_key' => 'header_banner'], ['name' => 'Header', 'is_active' => true]);
        $ad = AdConfiguration::create(['name' => 'Matrix Ad', 'provider_key' => 'adsense', 'ad_placement_id' => $placement->id, 'priority' => 1, 'device_visibility' => 'all', 'is_active' => false, 'safe_config_json' => ['pages' => ['home']]]);

        $params = [
            'article' => $article->id,
            'action' => 'publish',
            'category' => $category->id,
            'page' => $page->id,
            'media' => $media->id,
            'navigationItem' => $nav->id,
            'provider' => $provider->id,
            'run' => $aiRun->id,
            'source' => $source->id,
            'research' => $research->id,
            'claim' => $claim->id,
            'operation' => 'context',
            'automation' => $automation->id,
            'case' => $retention->id,
            'account' => $account->id,
            'delivery' => $delivery->id,
            'ad' => $ad->id,
        ];

        $guestPublicNames = ['admin.login', 'admin.login.store', 'admin.password.request', 'admin.password.email', 'admin.password.reset', 'admin.password.store', 'admin.logout'];
        $articleAllowedForEditor = ['admin.dashboard', 'admin.statistics', 'admin.reports', 'admin.analysis', 'admin.search', 'admin.help', 'admin.password.edit', 'admin.password.update', 'admin.articles.index', 'admin.articles.create', 'admin.articles.store', 'admin.articles.edit', 'admin.articles.update', 'admin.articles.preview', 'admin.news-editor.create', 'admin.news-editor.edit', 'admin.articles.validation', 'admin.articles.validation.action', 'admin.categories.index', 'admin.categories.create', 'admin.categories.store', 'admin.categories.edit', 'admin.categories.update', 'admin.categories.destroy'];

        $routes = app('router')->getRoutes()->getRoutes();
        $protectedCount = 0;

        foreach ($routes as $route) {
            $name = $route->getName();
            if (! $name || ! str_starts_with($name, 'admin.') || in_array($name, $guestPublicNames, true)) {
                continue;
            }
            $protectedCount++;

            $uri = '/'.$route->uri();
            $uri = preg_replace_callback('/\{([^}?]+)\??\}/', function (array $m) use ($params, $name): string {
                if ($m[1] === 'action') {
                    return match (true) {
                        str_starts_with($name, 'admin.social.accounts.') => 'configure',
                        str_starts_with($name, 'admin.social.delivery.') => 'cancel',
                        str_starts_with($name, 'admin.ai.') => 'test',
                        str_starts_with($name, 'admin.automation.') => 'cancel',
                        str_starts_with($name, 'admin.media.') => 'release',
                        str_starts_with($name, 'admin.articles.validation.') => 'analyze',
                        default => 'publish',
                    };
                }
                if ($m[1] === 'operation' && $name === 'admin.news-editor.operate') {
                    return 'rewrite';
                }
                if ($m[1] === 'provider' && str_starts_with($name, 'admin.social.')) {
                    return 'facebook';
                }

                return (string) ($params[$m[1]] ?? '1');
            }, $uri);

            $method = array_values(array_diff($route->methods(), ['HEAD']))[0];

            // 1. Guest rejected (302 to login or 401 JSON)
            $this->flushSession();
            auth()->logout();
            $guestJson = $this->json($method, $uri);
            $this->assertSame(401, $guestJson->getStatusCode(), "Expected 401 for guest {$method} {$uri} ({$name})");

            // 2. Scoped articles.manage user denied 403 on all non-article domains AND on article publish/delete
            if (! in_array($name, $articleAllowedForEditor, true)) {
                Cache::flush();
                $editorResp = $this->actingAs($articlesOnly)->json($method, $uri);
                $this->assertSame(403, $editorResp->getStatusCode(), "Expected 403 for scoped editor on {$method} {$uri} ({$name})");
            }
        }

        $this->assertGreaterThan(100, $protectedCount);

        // Unauthorized user probing nonexistent resource IDs must receive 403, not 404 existence oracle
        foreach (['/admin/ai/providers/999999/edit', '/admin/pages/999999/edit', '/admin/ads/999999/edit', '/admin/editor-images/999999/edit'] as $probe) {
            $this->actingAs($articlesOnly)->get($probe)->assertForbidden();
        }
    }

    private function createOwner(string $email): User
    {
        $role = Role::where('key', 'owner')->firstOrFail();
        $user = User::factory()->create(['email' => $email, 'status' => UserStatus::Active->value]);
        $user->roles()->attach($role->id, ['created_at' => now()]);

        return $user;
    }

    private function createScopedUser(string $permissionKey, string $email): User
    {
        $role = Role::firstOrCreate(['key' => 'scoped_'.str_replace('.', '_', $permissionKey)], ['name' => 'Scoped']);
        $perm = Permission::where('key', $permissionKey)->firstOrFail();
        $role->permissions()->syncWithoutDetaching([$perm->id => ['created_at' => now()]]);
        $user = User::factory()->create(['email' => $email, 'status' => UserStatus::Active->value]);
        $user->roles()->attach($role->id, ['created_at' => now()]);

        return $user;
    }
}
