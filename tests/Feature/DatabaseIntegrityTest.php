<?php

namespace Tests\Feature;

use App\Enums\AdPlacementType;
use App\Enums\ArticleContentType;
use App\Enums\ArticleStatus;
use App\Enums\MediaRightsStatus;
use App\Enums\MediaVisibility;
use App\Enums\PageStatus;
use App\Enums\SocialAttemptResult;
use App\Enums\SocialDeliveryStatus;
use App\Enums\VerificationStatus;
use App\Models\AdConfiguration;
use App\Models\AdPlacement;
use App\Models\AiProvider;
use App\Models\AiRun;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\ArticleSource;
use App\Models\ArticleTranslation;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Locale;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageRevision;
use App\Models\PageSection;
use App\Models\PageTranslation;
use App\Models\Permission;
use App\Models\PublicationEvent;
use App\Models\Redirect;
use App\Models\Role;
use App\Models\Setting;
use App\Models\SocialAccount;
use App\Models\SocialAttempt;
use App\Models\SocialDelivery;
use App\Models\User;
use App\Support\SchemaRules;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Comprehensive MySQL schema, relationship, constraint, Unicode, security, and transaction tests (P02-T01..T28).
 */
class DatabaseIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('news_app_test', DB::connection()->getDatabaseName());
    }

    public function test_p02_t01_and_t02_mysql_connectivity_and_environment_isolation(): void
    {
        $row = DB::selectOne('SELECT VERSION() AS version, DATABASE() AS db_name, 1 AS ok');

        $this->assertSame(1, (int) $row->ok);
        $this->assertSame('news_app_test', $row->db_name);
        $this->assertNotSame('news_app_dev', $row->db_name);
        $this->assertStringStartsWith('8.4.', $row->version);
    }

    public function test_p02_t06_primary_keys_are_unsigned_bigint_and_tables_use_innodb_utf8mb4(): void
    {
        $pkColumns = DB::select(
            "SELECT TABLE_NAME, COLUMN_TYPE, EXTRA
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND COLUMN_NAME = 'id'
               AND TABLE_NAME IN ('users', 'locales', 'categories', 'articles', 'pages', 'media', 'publication_events', 'audit_logs')"
        );

        $this->assertCount(8, $pkColumns);
        foreach ($pkColumns as $col) {
            $this->assertStringContainsString('bigint unsigned', strtolower($col->COLUMN_TYPE));
            $this->assertStringContainsString('auto_increment', strtolower($col->EXTRA));
        }

        $statuses = DB::select('SHOW TABLE STATUS');
        foreach ($statuses as $status) {
            $this->assertSame('InnoDB', $status->Engine);
            $this->assertSame('utf8mb4_unicode_ci', $status->Collation);
        }
    }

    public function test_p02_t07_t12_t13_t16_t17_t20_t23_eloquent_models_relationships_and_casts_work(): void
    {
        $locale = Locale::create([
            'code' => 'bn',
            'name' => 'Bengali',
            'native_name' => 'বাংলা',
            'direction' => 'ltr',
            'is_default' => false,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $user = User::factory()->create();
        $role = Role::create(['key' => 'editor', 'name' => 'Editor', 'is_system' => true]);
        $perm = Permission::create(['key' => 'articles.manage', 'group' => 'editorial']);
        $role->permissions()->attach($perm->id, ['created_at' => now()]);
        $user->roles()->attach($role->id, ['created_at' => now()]);

        $category = Category::factory()->create(['slug' => 'technology', 'default_name' => 'Technology']);
        CategoryTranslation::create([
            'category_id' => $category->id,
            'locale' => $locale->code,
            'name' => 'প্রযুক্তি',
            'slug' => 'projukti',
            'description' => 'প্রযুক্তি বিষয়ক সংবাদ',
            'seo_title' => 'প্রযুক্তি SEO',
            'seo_description' => 'প্রযুক্তি বিবরণ',
        ]);

        $media = Media::factory()->create([
            'uploaded_by' => $user->id,
            'visibility' => MediaVisibility::Public,
            'rights_status' => MediaRightsStatus::Cleared,
        ]);

        $article = Article::factory()->create([
            'author_id' => $user->id,
            'category_id' => $category->id,
            'featured_media_id' => $media->id,
            'content_type' => ArticleContentType::Blog,
            'status' => ArticleStatus::Published,
            'verification_status' => VerificationStatus::Verified,
            'is_featured' => true,
            'is_story' => true,
            'event_date' => '2026-12-03',
            'published_at' => now()->utc(),
            'correction_reason' => 'Clarified figure',
        ]);

        $revision = ArticleRevision::create([
            'article_id' => $article->id,
            'revision_no' => 1,
            'editor_id' => $user->id,
            'snapshot_json' => ['headline' => 'Snapshot headline'],
            'verification_status' => VerificationStatus::Verified,
            'is_significant_correction' => false,
        ]);
        $article->update(['current_revision_id' => $revision->id]);

        $translation = ArticleTranslation::create([
            'article_id' => $article->id,
            'locale' => $locale->code,
            'slug' => 'test-blog-bn',
            'headline' => 'পরীক্ষামূলক শিরোনাম',
            'summary' => 'সারাংশ',
            'body' => '<p>বিস্তারিত</p>',
            'seo_title' => 'SEO শিরোনাম',
            'seo_description' => 'SEO বিবরণ',
            'canonical_url' => 'https://example.test/bn/news/test-blog-bn',
            'og_title' => 'OG শিরোনাম',
            'og_description' => 'OG বিবরণ',
            'og_image_media_id' => $media->id,
            'robots_index' => true,
            'verification_status' => VerificationStatus::Verified,
        ]);

        $source = ArticleSource::factory()->create([
            'article_id' => $article->id,
            'revision_id' => $revision->id,
            'verification_status' => VerificationStatus::Verified,
        ]);

        $article->media()->attach($media->id, ['role' => 'featured', 'sort_order' => 1]);

        $loaded = Article::with([
            'author.roles.permissions',
            'category.translations',
            'featuredMedia',
            'currentRevision',
            'translations.ogImage',
            'sources',
            'media',
        ])->findOrFail($article->id);

        $this->assertSame(ArticleContentType::Blog, $loaded->content_type);
        $this->assertSame(ArticleStatus::Published, $loaded->status);
        $this->assertTrue($loaded->is_featured);
        $this->assertTrue($loaded->is_story);
        $this->assertSame($revision->id, $loaded->currentRevision->id);
        $this->assertCount(1, $loaded->translations);
        $this->assertSame($translation->canonical_url, $loaded->translations->first()->canonical_url);
        $this->assertCount(1, $loaded->sources);
        $this->assertSame($source->id, $loaded->sources->first()->id);
        $this->assertCount(1, $loaded->media);
        $this->assertSame('editor', $loaded->author->roles->first()->key);
        $this->assertSame('articles.manage', $loaded->author->roles->first()->permissions->first()->key);
    }

    public function test_p02_t08_invalid_foreign_keys_are_rejected(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        $this->expectException(QueryException::class);
        Article::create([
            'author_id' => $user->id,
            'category_id' => 999999,
            'content_type' => ArticleContentType::News,
            'status' => ArticleStatus::Draft,
            'verification_status' => VerificationStatus::Pending,
        ]);

        unset($category);
    }

    public function test_p02_t09_and_t21_unique_constraints_enforce_deduplication(): void
    {
        $locale = Locale::factory()->create(['code' => 'en', 'name' => 'English', 'native_name' => 'English']);
        $articleA = Article::factory()->create();
        $articleB = Article::factory()->create();

        ArticleTranslation::factory()->create([
            'article_id' => $articleA->id,
            'locale' => $locale->code,
            'slug' => 'duplicate-slug-check',
        ]);

        $slugFailed = false;
        try {
            ArticleTranslation::factory()->create([
                'article_id' => $articleB->id,
                'locale' => $locale->code,
                'slug' => 'duplicate-slug-check',
            ]);
        } catch (QueryException) {
            $slugFailed = true;
        }
        $this->assertTrue($slugFailed, 'Duplicate (locale, slug) must fail.');

        $event = PublicationEvent::factory()->create(['article_id' => $articleA->id]);
        $account = SocialAccount::factory()->create();

        $delivery = SocialDelivery::factory()->create([
            'publication_event_id' => $event->id,
            'social_account_id' => $account->id,
        ]);

        $deliveryFailed = false;
        try {
            SocialDelivery::factory()->create([
                'publication_event_id' => $event->id,
                'social_account_id' => $account->id,
            ]);
        } catch (QueryException) {
            $deliveryFailed = true;
        }
        $this->assertTrue($deliveryFailed, 'Duplicate (publication_event_id, social_account_id) must fail.');

        SocialAttempt::create([
            'social_delivery_id' => $delivery->id,
            'attempt_no' => 1,
            'result_category' => SocialAttemptResult::RateLimited,
            'http_status' => 429,
        ]);

        $attemptFailed = false;
        try {
            SocialAttempt::create([
                'social_delivery_id' => $delivery->id,
                'attempt_no' => 1,
                'result_category' => SocialAttemptResult::Success,
                'http_status' => 200,
            ]);
        } catch (QueryException) {
            $attemptFailed = true;
        }
        $this->assertTrue($attemptFailed, 'Duplicate (social_delivery_id, attempt_no) must fail.');
    }

    public function test_p02_t10_t11_t22_schema_validation_rules_and_defaults_enforce_integrity(): void
    {
        $locale = Locale::factory()->create(['code' => 'en', 'name' => 'English', 'native_name' => 'English']);
        $placement = AdPlacement::factory()->create([
            'placement_key' => 'header_banner',
            'placement_type' => AdPlacementType::Banner,
        ]);

        $this->assertFalse($placement->fresh()->is_active);

        $badAd = Validator::make([
            'ad_placement_id' => $placement->id,
            'provider_key' => 'adsense',
            'slot_identifier' => '<script>alert(1)</script>',
            'device_visibility' => 'all',
        ], SchemaRules::adConfigurationRules());
        $this->assertTrue($badAd->fails());

        $goodAd = Validator::make([
            'ad_placement_id' => $placement->id,
            'provider_key' => 'adsense',
            'slot_identifier' => 'ca-pub-slot-101',
            'device_visibility' => 'desktop',
            'frequency_cap_minutes' => 60,
            'is_active' => false,
        ], SchemaRules::adConfigurationRules());
        $this->assertTrue($goodAd->passes());

        $adConfig = AdConfiguration::create($goodAd->validated());
        $this->assertFalse($adConfig->is_active);

        $badSource = Validator::make([
            'article_id' => Article::factory()->create()->id,
            'url' => 'http://127.0.0.1/internal',
            'normalized_url_hash' => hash('sha256', 'x'),
            'publisher_name' => 'Internal',
            'source_type' => 'official',
            'retrieved_at' => now()->toDateTimeString(),
            'verification_status' => VerificationStatus::Pending->value,
        ], SchemaRules::articleSourceRules());
        $this->assertTrue($badSource->fails(), 'Non-HTTPS source URL must fail SchemaRules.');

        $badRedirect = Validator::make([
            'locale' => $locale->code,
            'old_path' => '/same',
            'destination_path' => '/same',
            'status_code' => 301,
        ], SchemaRules::redirectRules());
        $this->assertTrue($badRedirect->fails(), 'Looping redirect must fail.');
    }

    public function test_p02_t14_and_t15_mass_assignment_and_sensitive_attribute_protection(): void
    {
        $user = new User([
            'id' => 99999,
            'name' => 'Test Editor',
            'email' => 'editor@example.test',
            'password' => 'secret-pass-123',
            'status' => 'suspended',
        ]);
        $user->save();

        $freshUser = $user->fresh();
        $this->assertNotSame(99999, $freshUser->id);
        $this->assertSame('active', $freshUser->status);
        $userArray = $freshUser->toArray();
        $this->assertArrayNotHasKey('password', $userArray);
        $this->assertArrayNotHasKey('remember_token', $userArray);

        $provider = AiProvider::factory()->create([
            'encrypted_credentials' => ['api_key' => 'sk-test-never-leak'],
        ]);
        $rawProviderRow = DB::table('ai_providers')->where('id', $provider->id)->first();
        $this->assertStringNotContainsString('sk-test-never-leak', (string) $rawProviderRow->encrypted_credentials);
        $this->assertArrayNotHasKey('encrypted_credentials', $provider->fresh()->toArray());
        $this->assertSame('sk-test-never-leak', $provider->fresh()->encrypted_credentials['api_key']);

        $social = SocialAccount::factory()->create([
            'encrypted_credentials' => ['page_token' => 'fb-token-never-leak'],
        ]);
        $rawSocialRow = DB::table('social_accounts')->where('id', $social->id)->first();
        $this->assertStringNotContainsString('fb-token-never-leak', (string) $rawSocialRow->encrypted_credentials);
        $this->assertArrayNotHasKey('encrypted_credentials', $social->fresh()->toArray());

        $sensitiveSetting = Setting::factory()->create([
            'key' => 'r2.secret',
            'value' => 'super-secret-value',
            'is_sensitive' => true,
        ]);
        $this->assertSame('[REDACTED]', $sensitiveSetting->fresh()->toArray()['value']);
        $this->assertSame('super-secret-value', $sensitiveSetting->fresh()->value);
    }

    public function test_p02_t18_and_t19_editable_pages_sections_settings_nav_and_redirects(): void
    {
        $locale = Locale::factory()->create(['code' => 'en', 'name' => 'English', 'native_name' => 'English']);
        $user = User::factory()->create();

        $page = Page::create([
            'route_key' => 'privacy-policy',
            'template_key' => 'legal_page',
            'page_group' => 'legal',
            'status' => PageStatus::Draft,
            'is_system_mandatory' => true,
        ]);

        $revision = PageRevision::create([
            'page_id' => $page->id,
            'revision_no' => 1,
            'editor_id' => $user->id,
            'config_snapshot_json' => ['sections' => ['legal_body']],
            'change_note' => 'Initial legal template',
        ]);
        $page->update(['current_revision_id' => $revision->id]);

        PageTranslation::create([
            'page_id' => $page->id,
            'locale' => $locale->code,
            'title' => 'Privacy Policy',
            'slug' => 'privacy-policy',
            'body_sanitized' => '<p>Draft placeholder pending owner review.</p>',
            'robots_directive' => 'index,follow',
        ]);

        PageSection::create([
            'page_id' => $page->id,
            'section_key' => 'legal_header',
            'locale' => $locale->code,
            'locale_scope' => $locale->code,
            'settings_json' => ['show_effective_date' => true],
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        NavigationItem::create([
            'menu_group' => 'footer',
            'locale' => $locale->code,
            'label' => 'Privacy Policy',
            'route_key' => 'privacy-policy',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        Redirect::create([
            'locale' => $locale->code,
            'old_path' => '/old-privacy',
            'destination_path' => '/privacy-policy',
            'status_code' => 301,
            'is_active' => true,
        ]);

        Setting::create([
            'key' => 'site.brand_name',
            'group' => 'branding',
            'locale' => $locale->code,
            'scope_key' => $locale->code,
            'value_type' => 'string',
            'value' => 'Pending Owner Brand',
            'is_public' => true,
            'updated_by' => $user->id,
        ]);

        $loadedPage = Page::with(['currentRevision', 'translations', 'sections'])->findOrFail($page->id);
        $this->assertSame($revision->id, $loadedPage->currentRevision->id);
        $this->assertSame('Privacy Policy', $loadedPage->translations->first()->title);
        $this->assertCount(1, $loadedPage->sections);
        $this->assertSame(1, NavigationItem::where('route_key', 'privacy-policy')->count());
        $this->assertSame(1, Redirect::where('old_path', '/old-privacy')->count());
    }

    public function test_p02_t24_and_t25_global_unicode_and_utc_datetime_storage(): void
    {
        $locale = Locale::factory()->create(['code' => 'bn', 'name' => 'Bengali', 'native_name' => 'বাংলা']);
        $user = User::factory()->create();
        $category = Category::factory()->create();

        $headline = 'বাংলা সংবাদ • أخبار عالمية • 最新ニュース • Global 📰🌍';
        $utcTime = now('UTC')->startOfSecond();

        $article = Article::factory()->create([
            'author_id' => $user->id,
            'category_id' => $category->id,
            'event_date' => '2026-12-03',
            'published_at' => $utcTime,
        ]);

        $translation = ArticleTranslation::create([
            'article_id' => $article->id,
            'locale' => $locale->code,
            'slug' => 'global-unicode-test',
            'headline' => $headline,
            'body' => 'বিস্তারিত প্রতিবেদন ✨',
        ]);

        $tzRow = DB::selectOne('SELECT @@session.time_zone AS tz');
        $this->assertSame('+00:00', $tzRow->tz);
        $this->assertSame($headline, $translation->fresh()->headline);
        $this->assertSame('বিস্তারিত প্রতিবেদন ✨', $translation->fresh()->body);
        $this->assertSame($utcTime->toIso8601String(), $article->fresh()->published_at->utc()->toIso8601String());
        $this->assertSame('2026-12-03', $article->fresh()->event_date->format('Y-m-d'));
    }

    public function test_p02_t26_transaction_commit_and_rollback_preserve_atomicity(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        $committedId = null;
        DB::transaction(function () use ($user, $category, &$committedId): void {
            $article = Article::factory()->create([
                'author_id' => $user->id,
                'category_id' => $category->id,
                'status' => ArticleStatus::Published,
                'published_at' => now()->utc(),
            ]);
            $rev = ArticleRevision::factory()->create(['article_id' => $article->id]);
            PublicationEvent::create([
                'article_id' => $article->id,
                'revision_id' => $rev->id,
                'event_key' => 'commit_' . Str::uuid(),
                'state' => 'pending',
            ]);
            $committedId = $article->id;
        });
        $this->assertDatabaseHas('articles', ['id' => $committedId]);
        $this->assertDatabaseHas('publication_events', ['article_id' => $committedId]);

        $rolledBackKey = 'rollback_' . Str::uuid();
        try {
            DB::transaction(function () use ($user, $category, $rolledBackKey): void {
                $article = Article::factory()->create([
                    'author_id' => $user->id,
                    'category_id' => $category->id,
                ]);
                $rev = ArticleRevision::factory()->create(['article_id' => $article->id]);
                PublicationEvent::create([
                    'article_id' => $article->id,
                    'revision_id' => $rev->id,
                    'event_key' => $rolledBackKey,
                    'state' => 'pending',
                ]);
                throw new \RuntimeException('Simulated failure before commit');
            });
        } catch (\RuntimeException) {
            // Expected rollback trigger
        }

        $this->assertDatabaseMissing('publication_events', ['event_key' => $rolledBackKey]);
    }

    public function test_p02_t27_deletion_rules_restrict_published_history_and_cascade_children(): void
    {
        $locale = Locale::factory()->create(['code' => 'es', 'name' => 'Spanish', 'native_name' => 'Español']);
        $category = Category::factory()->create();
        CategoryTranslation::create([
            'category_id' => $category->id,
            'locale' => $locale->code,
            'name' => 'Tecnología',
            'slug' => 'tecnologia',
        ]);

        // Cascade deletes category_translations when category has no articles
        $category->delete();
        $this->assertDatabaseMissing('category_translations', ['slug' => 'tecnologia']);

        // Restrict prevents deleting category referenced by an article
        $protectedCategory = Category::factory()->create();
        $article = Article::factory()->create(['category_id' => $protectedCategory->id]);

        $restricted = false;
        try {
            DB::table('categories')->where('id', $protectedCategory->id)->delete();
        } catch (QueryException) {
            $restricted = true;
        }
        $this->assertTrue($restricted, 'Deleting category with articles must be restricted by FK.');
        $this->assertDatabaseHas('articles', ['id' => $article->id]);

        // AI & Audit records also persist cleanly
        $aiRun = AiRun::factory()->create(['article_id' => $article->id, 'locale' => $locale->code]);
        $audit = AuditLog::create([
            'actor_type' => 'system',
            'action' => 'phase02.verify',
            'entity_type' => 'article',
            'entity_id' => $article->id,
            'changes_summary_json' => ['status' => 'draft'],
            'correlation_id' => (string) Str::uuid(),
        ]);

        $this->assertDatabaseHas('ai_runs', ['id' => $aiRun->id]);
        $this->assertDatabaseHas('audit_logs', ['id' => $audit->id]);
    }

    public function test_p02_t28_reference_seeder_is_idempotent_and_creates_no_demo_news_or_users(): void
    {
        $this->seed(FoundationReferenceSeeder::class);
        $this->seed(FoundationReferenceSeeder::class);

        $this->assertSame(3, Role::count());
        $this->assertSame(8, Permission::count());
        $this->assertSame(2, Locale::count());
        $this->assertSame(7, AdPlacement::count());
        $this->assertDatabaseHas('ad_placements', ['placement_key' => 'left_sidebar_banner', 'is_active' => false]);
        $this->assertDatabaseHas('ad_placements', ['placement_key' => 'right_sidebar_banner', 'is_active' => false]);
        $this->assertSame(0, AdPlacement::where('is_active', true)->count());
        $this->assertSame(17, Page::count());
        $this->assertSame(0, Article::count());
        $this->assertSame(0, User::count());
    }
}
