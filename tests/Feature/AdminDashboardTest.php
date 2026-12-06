<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\MediaRightsStatus;
use App\Enums\MediaVisibility;
use App\Enums\PageStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Category;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\AdminAuthService;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Administrative dashboard and global website settings (P07).
 */
class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const STRONG_PASSWORD = 'Owner-Test#Pass9482!Secure';

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('news_app_test', DB::connection()->getDatabaseName());
        $this->seed(FoundationReferenceSeeder::class);
    }

    public function test_dashboard_uses_stored_counts_and_omits_future_modules(): void
    {
        $owner = $this->owner('owner-dash@example.test');
        $category = Category::factory()->create();
        $draft = Article::factory()->create([
            'author_id' => $owner->id,
            'category_id' => $category->id,
            'status' => ArticleStatus::Draft,
        ]);
        ArticleTranslation::factory()->create([
            'article_id' => $draft->id,
            'locale' => 'en',
            'headline' => 'Hidden Draft Item',
            'slug' => 'hidden-draft-item',
        ]);
        $published = Article::factory()->create([
            'author_id' => $owner->id,
            'category_id' => $category->id,
            'status' => ArticleStatus::Published,
            'verification_status' => VerificationStatus::Verified,
            'published_at' => now()->subHour(),
            'story_expires_at' => null,
        ]);
        ArticleTranslation::factory()->create([
            'article_id' => $published->id,
            'locale' => 'en',
            'headline' => 'Visible Harbor Story',
            'slug' => 'visible-harbor-story',
        ]);
        Page::query()->where('route_key', 'privacy-policy')->update(['status' => PageStatus::Published->value]);

        $this->get('/admin')->assertRedirect('/admin/login');

        $response = $this->actingAs($owner)->get('/admin');

        $response->assertOk();
        $response->assertSee('Dashboard', false);
        $response->assertSeeInOrder(['Statistics', 'Reports', 'Analyze Report', 'AI &amp; News Room', 'All Post', 'Research Room', 'AI Config', 'Social Share Config', 'SEO &amp; AI', 'User &amp; Access', 'Settings', 'Visit News Page', 'Logout', 'Help'], false);
        $response->assertSee('id="count-articles">'.Article::query()->count(), false);
        $response->assertSee('id="count-published">'.Article::query()->where('status', ArticleStatus::Published)->count(), false);
        $response->assertSee('id="count-drafts">'.Article::query()->where('status', ArticleStatus::Draft)->count(), false);
        $response->assertSee('id="count-categories">'.Category::query()->count(), false);
        $response->assertSee(route('admin.categories.edit', $category), false);
        $response->assertSee('id="count-pages">'.Page::query()->where('status', PageStatus::Published)->count(), false);
        $response->assertSee('Visible Harbor Story', false);
        $response->assertSee(route('news.show', ['slug' => 'visible-harbor-story']), false);
        $response->assertSee('Hidden Draft Item', false);
        $response->assertSee('Not public', false);
        $response->assertDontSee('No articles are stored.', false);
        $response->assertDontSee('>Edit<', false);
        $response->assertDontSee('Analytics', false);
        $response->assertSee('AI &amp; News Room', false);
        $response->assertDontSee('Schedule Post', false);
        $response->assertDontSee('Revenue', false);
        $response->assertDontSee('Visitors', false);
        $response->assertSee('aria-current="page"', false);
        $this->assertSame(1, substr_count($response->getContent(), '<h1'));

        $this->actingAs($owner)->get('/admin/news')->assertNotFound();
        $this->actingAs($owner)->get('/admin/analytics')->assertNotFound();
        $this->actingAs($owner)->get('/admin/ai')->assertNotFound();
    }

    public function test_settings_navigation_follows_permission_and_account_eligibility(): void
    {
        $owner = $this->owner('owner-nav@example.test');
        $desk = $this->userWithPermission('desk-operator@example.test', 'articles.manage', 'desk-test', 'Desk Test');
        $pageEditor = $this->userWithPermission('page-operator@example.test', 'pages.manage', 'page-test', 'Page Test');
        $editor = $this->createUserWithRole('editor', 'Bare Editor', 'bare-editor@example.test');
        $category = Category::factory()->create();

        $ownerPage = $this->actingAs($owner)->get('/admin');
        $ownerPage->assertOk();
        $ownerPage->assertSee('Company Name', false);
        $ownerPage->assertSee(route('admin.settings.company'), false);
        $ownerPage->assertSee(route('admin.settings.seo'), false);
        $ownerPage->assertSee('Password Security', false);
        $ownerPage->assertSee('Access &amp; Permissions', false);

        $this->flushSession();
        $deskPage = $this->actingAs($desk)->get('/admin');
        $deskPage->assertOk();
        $deskPage->assertDontSee(route('admin.settings.branding'), false);
        $deskPage->assertSee('Password Security', false);
        $this->actingAs($desk)->get('/admin/settings/branding')->assertForbidden();
        $this->actingAs($desk)->put('/admin/settings/branding', [
            'brand_name' => 'Stolen Name',
        ])->assertForbidden();
        $this->assertDatabaseMissing('settings', ['key' => 'site.brand_name']);

        $this->flushSession();
        $this->actingAs($pageEditor)->get('/admin')->assertOk()
            ->assertDontSee(route('admin.categories.edit', $category), false)
            ->assertDontSee(route('admin.categories.index'), false);

        $this->flushSession();
        $this->actingAs($editor)
            ->get('/admin')
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');
    }

    public function test_branding_persists_plain_text_and_rejects_markup_and_extra_fields(): void
    {
        $owner = $this->owner('owner-brand@example.test');

        $this->actingAs($owner)
            ->put('/admin/settings/branding', [
                'brand_name' => 'Harbor Desk',
                'tagline' => 'Verified reporting',
                'copyright_text' => 'Copyright Harbor Desk',
                'logo_media_id' => '',
                'favicon_media_id' => '',
                'stolen_key' => 'secret',
                'is_sensitive' => '1',
            ])
            ->assertRedirect(route('admin.settings.branding'))
            ->assertSessionHas('status', 'Branding settings saved.');

        $brand = Setting::query()->where('key', 'site.brand_name')->first();
        $this->assertNotNull($brand);
        $this->assertSame('Harbor Desk', $brand->value);
        $this->assertFalse($brand->is_sensitive);
        $this->assertTrue($brand->is_public);
        $this->assertDatabaseMissing('settings', ['key' => 'stolen_key']);

        $this->actingAs($owner)
            ->from('/admin/settings/branding')
            ->put('/admin/settings/branding', [
                'brand_name' => '<script>alert(1)</script>',
                'tagline' => 'Verified reporting',
                'copyright_text' => 'Copyright Harbor Desk',
            ])
            ->assertRedirect('/admin/settings/branding')
            ->assertSessionHasErrors('brand_name');

        $this->assertSame('Harbor Desk', Setting::query()->where('key', 'site.brand_name')->value('value'));

        $rendered = $this->actingAs($owner)->get('/admin/settings/branding');
        $rendered->assertOk();
        $rendered->assertSee('Harbor Desk', false);
        $rendered->assertDontSee('<script>alert(1)</script>', false);
        $rendered->assertSee('name="_token"', false);
        $rendered->assertSee('<label for="brand_name"', false);

        $public = $this->get('/');
        $public->assertOk();
        $public->assertSee('Harbor Desk', false);
        $public->assertSee('Copyright Harbor Desk', false);
    }

    public function test_logo_and_favicon_require_a_public_cleared_image(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('tests/logo.webp', 'image');
        Storage::disk('public')->put('tests/favicon.webp', 'image');

        $owner = $this->owner('owner-media@example.test');
        $private = Media::factory()->create([
            'disk' => 'local',
            'visibility' => MediaVisibility::Private,
            'rights_status' => MediaRightsStatus::Pending,
            'original_filename' => 'private.webp',
        ]);
        $logo = Media::factory()->create([
            'disk' => 'public',
            'storage_key' => 'tests/logo.webp',
            'mime_type' => 'image/webp',
            'visibility' => MediaVisibility::Public,
            'rights_status' => MediaRightsStatus::Cleared,
            'original_filename' => 'logo.webp',
        ]);
        $favicon = Media::factory()->create([
            'disk' => 'public',
            'storage_key' => 'tests/favicon.webp',
            'mime_type' => 'image/webp',
            'visibility' => MediaVisibility::Public,
            'rights_status' => MediaRightsStatus::Cleared,
            'original_filename' => 'favicon.webp',
        ]);

        $this->actingAs($owner)->put('/admin/settings/branding', $this->branding([
            'brand_name' => 'Kept Name',
        ]))->assertRedirect(route('admin.settings.branding'));

        $this->actingAs($owner)
            ->from('/admin/settings/branding')
            ->put('/admin/settings/branding', $this->branding([
                'brand_name' => 'Changed Name',
                'logo_media_id' => $private->id,
            ]))
            ->assertSessionHasErrors('logo_media_id');

        $this->assertSame('Kept Name', Setting::query()->where('key', 'site.brand_name')->value('value'));
        $this->assertDatabaseMissing('settings', ['key' => 'site.logo_media_id']);

        $this->actingAs($owner)->put('/admin/settings/branding', $this->branding([
            'brand_name' => 'Kept Name',
            'logo_media_id' => $logo->id,
            'favicon_media_id' => $favicon->id,
        ]))->assertSessionHas('status', 'Branding settings saved.');

        $this->assertSame((string) $logo->id, Setting::query()->where('key', 'site.logo_media_id')->value('value'));
        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('tests/logo.webp', false);
        $home->assertSee('tests/favicon.webp', false);
        $home->assertDontSee('private.webp', false);
    }

    public function test_homepage_settings_update_public_hero_search_and_section_visibility(): void
    {
        $owner = $this->owner('owner-home@example.test');

        $this->actingAs($owner)
            ->put('/admin/settings/homepage', $this->homepage([
                'hero_heading' => 'Desk Heading',
                'hero_supporting_text' => 'Supporting desk copy',
                'search_button_label' => 'Look up',
                'sections' => [
                    'stories' => ['title' => 'Field Notes', 'see_all' => 'All stories', 'visible' => '1'],
                ],
            ]))
            ->assertRedirect(route('admin.settings.homepage'))
            ->assertSessionHas('status', 'Homepage settings saved.');

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('Desk Heading', false);
        $home->assertSee('Supporting desk copy', false);
        $home->assertSee('Look up', false);
        $home->assertSee('Field Notes', false);
        $home->assertSee('data-section="stories"', false);

        $this->actingAs($owner)->put('/admin/settings/homepage', $this->homepage([
            'hero_heading' => 'Desk Heading',
            'sections' => [
                'stories' => ['visible' => '0', 'title' => 'Field Notes'],
            ],
        ]))->assertSessionHas('status', 'Homepage settings saved.');

        $hidden = $this->get('/');
        $hidden->assertOk();
        $hidden->assertDontSee('data-section="stories"', false);
        $hidden->assertSee('data-section="news"', false);
        $hidden->assertSee('Desk Heading', false);
    }

    public function test_navigation_rejects_unsafe_destinations_and_duplicates(): void
    {
        $owner = $this->owner('owner-links@example.test');
        $before = NavigationItem::query()->count();

        $this->actingAs($owner)
            ->post('/admin/settings/navigation', $this->navigationItem(['label' => 'Home Desk', 'route_key' => 'home']))
            ->assertRedirect(route('admin.settings.navigation'))
            ->assertSessionHas('status', 'Navigation item saved.');
        $this->assertSame($before + 1, NavigationItem::query()->count());

        $this->actingAs($owner)
            ->from('/admin/settings/navigation')
            ->post('/admin/settings/navigation', $this->navigationItem(['label' => 'About Draft', 'route_key' => 'about']))
            ->assertSessionHasErrors('route_key');
        $this->assertSame($before + 1, NavigationItem::query()->count());

        $about = Page::query()->where('route_key', 'about')->sole();
        $about->update(['status' => PageStatus::Published]);
        $this->actingAs($owner)
            ->from('/admin/settings/navigation')
            ->post('/admin/settings/navigation', $this->navigationItem(['label' => 'About Without Translation', 'route_key' => 'about']))
            ->assertSessionHasErrors('route_key');
        PageTranslation::factory()->for($about)->create(['locale' => 'en', 'slug' => 'about']);
        $this->actingAs($owner)
            ->post('/admin/settings/navigation', $this->navigationItem(['label' => 'About Desk', 'route_key' => 'about']))
            ->assertSessionHas('status', 'Navigation item saved.');

        $category = Category::factory()->create(['slug' => 'world-desk', 'default_name' => 'World Desk', 'is_active' => true]);
        $this->actingAs($owner)->post('/admin/settings/navigation', $this->navigationItem([
            'label' => 'World Desk',
            'destination_type' => 'category',
            'route_key' => '',
            'category_slug' => $category->slug,
        ]))->assertSessionHas('status', 'Navigation item saved.');

        $this->actingAs($owner)->post('/admin/settings/navigation', $this->navigationItem([
            'label' => 'Harbor Wire',
            'menu_group' => 'social',
            'destination_type' => 'external',
            'route_key' => '',
            'external_url' => 'https://x.com/harbor_desk',
            'open_in_new_tab' => '1',
        ]))->assertSessionHas('status', 'Navigation item saved.');

        $this->actingAs($owner)
            ->from('/admin/settings/navigation')
            ->post('/admin/settings/navigation', $this->navigationItem([
                'label' => 'Invalid social profile',
                'menu_group' => 'social',
                'destination_type' => 'external',
                'route_key' => '',
                'external_url' => 'https://example.com/harbor-desk',
            ]))
            ->assertSessionHasErrors('external_url');

        $this->actingAs($owner)
            ->from('/admin/settings/navigation')
            ->post('/admin/settings/navigation', $this->navigationItem([
                'label' => 'Script Link',
                'destination_type' => 'external',
                'route_key' => '',
                'external_url' => 'javascript:alert(1)',
            ]))
            ->assertSessionHasErrors('external_url');

        $this->actingAs($owner)
            ->from('/admin/settings/navigation')
            ->post('/admin/settings/navigation', $this->navigationItem([
                'label' => 'Admin Leak',
                'destination_type' => 'external',
                'route_key' => '',
                'external_url' => 'https://example.com/admin',
            ]))
            ->assertSessionHasErrors('external_url');

        $this->actingAs($owner)
            ->from('/admin/settings/navigation')
            ->post('/admin/settings/navigation', $this->navigationItem(['label' => 'home desk', 'route_key' => 'home']))
            ->assertSessionHasErrors('label');

        $public = $this->get('/');
        $public->assertOk();
        $public->assertSee('Home Desk', false);
        $public->assertSee('About Desk', false);
        $public->assertSee('/category/world-desk', false);
        $public->assertSee('Harbor Wire', false);
        $public->assertSee('https://x.com/harbor_desk', false);
        $public->assertDontSee('Invalid social profile', false);
        $public->assertDontSee('javascript:', false);
        $public->assertDontSee('Script Link', false);
        $public->assertDontSee('Admin Leak', false);
    }

    public function test_navigation_delete_requires_confirmation_and_disabled_items_stay_off_the_public_site(): void
    {
        $owner = $this->owner('owner-delete@example.test');

        $this->actingAs($owner)->post('/admin/settings/navigation', $this->navigationItem([
            'label' => 'Temporary Desk',
        ]))->assertSessionHas('status', 'Navigation item saved.');
        $item = NavigationItem::query()->where('label', 'Temporary Desk')->firstOrFail();

        $this->actingAs($owner)
            ->from('/admin/settings/navigation')
            ->delete(route('admin.settings.navigation.destroy', $item))
            ->assertSessionHasErrors('confirm');
        $this->assertDatabaseHas('navigation_items', ['id' => $item->id]);

        $this->actingAs($owner)
            ->delete(route('admin.settings.navigation.destroy', $item), ['confirm' => 'delete'])
            ->assertRedirect(route('admin.settings.navigation'))
            ->assertSessionHas('status', 'Navigation item deleted.');
        $this->assertDatabaseMissing('navigation_items', ['id' => $item->id]);
        $this->get('/')->assertDontSee('Temporary Desk', false);

        $this->actingAs($owner)->post('/admin/settings/navigation', $this->navigationItem([
            'label' => 'Quiet Link',
            'is_enabled' => '0',
        ]))->assertSessionHas('status', 'Navigation item saved.');

        $this->get('/')->assertDontSee('Quiet Link', false);
        $this->actingAs($owner)->get('/admin/settings/navigation')->assertSee('Quiet Link', false);
    }

    public function test_footer_settings_render_publicly_and_link_to_social_profiles(): void
    {
        $owner = $this->owner('owner-footer@example.test');

        $this->actingAs($owner)
            ->from('/admin/settings/footer')
            ->put('/admin/settings/footer', [
                'public_email' => 'not-an-email',
                'public_phone' => '555-0100',
                'public_address' => '1 Harbor Road',
                'copyright_text' => 'Copyright Harbor Desk',
            ])
            ->assertSessionHasErrors('public_email');

        $this->actingAs($owner)
            ->put('/admin/settings/footer', [
                'public_email' => 'desk@example.test',
                'public_phone' => '555-0100',
                'public_address' => '1 Harbor Road',
                'copyright_text' => 'Copyright Harbor Desk',
            ])
            ->assertRedirect(route('admin.settings.footer'))
            ->assertSessionHas('status', 'Footer settings saved.');

        $form = $this->actingAs($owner)->get('/admin/settings/footer');
        $form->assertOk();
        $form->assertSee(route('admin.settings.footer.follow-us'), false);
        $form->assertSee('Social Media Links', false);

        $public = $this->get('/');
        $public->assertOk();
        $public->assertSee('desk@example.test', false);
        $public->assertSee('555-0100', false);
        $public->assertSee('1 Harbor Road', false);
        $public->assertSee('Copyright Harbor Desk', false);
        $public->assertDontSee('not-an-email', false);
    }

    public function test_default_seo_metadata_is_used_when_the_home_page_has_no_own_metadata(): void
    {
        $owner = $this->owner('owner-seo@example.test');
        $app = (string) config('app.name');

        $this->actingAs($owner)
            ->put('/admin/settings/seo', [
                'default_meta_title' => 'Harbor Desk Title',
                'default_meta_description' => 'Harbor desk description for readers.',
                'social_share_title' => 'Harbor Share',
                'social_share_description' => 'Harbor share description.',
            ])
            ->assertRedirect(route('admin.settings.search-defaults'))
            ->assertSessionHas('status', 'SEO settings saved.');

        $this->assertSame('Harbor Desk Title', Setting::query()->where('key', 'site.default_meta_title')->value('value'));
        $this->assertSame('seo', Setting::query()->where('key', 'site.default_meta_title')->value('group'));

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('Harbor Desk Title — '.$app, false);
        $home->assertSee('Harbor Share — '.$app, false);
        $home->assertSee('Harbor desk description for readers.', false);
        $home->assertSee('Harbor share description.', false);

        $this->actingAs($owner)
            ->from('/admin/settings/seo')
            ->put('/admin/settings/seo', [
                'default_meta_title' => '<script>title</script>',
                'default_meta_description' => 'Harbor desk description for readers.',
                'social_share_title' => 'Harbor Share',
                'social_share_description' => 'Harbor share description.',
            ])
            ->assertSessionHasErrors('default_meta_title');
        $this->assertSame('Harbor Desk Title', Setting::query()->where('key', 'site.default_meta_title')->value('value'));
    }

    public function test_public_homepage_reflects_a_settings_change_after_the_cache_was_warmed(): void
    {
        $owner = $this->owner('owner-cache@example.test');

        $this->actingAs($owner)->put('/admin/settings/homepage', $this->homepage([
            'hero_heading' => 'Cached Heading',
        ]))->assertSessionHas('status', 'Homepage settings saved.');
        $this->get('/')->assertSee('Cached Heading', false);

        $this->actingAs($owner)->put('/admin/settings/homepage', $this->homepage([
            'hero_heading' => 'Fresh Heading',
        ]))->assertSessionHas('status', 'Homepage settings saved.');

        $fresh = $this->get('/');
        $fresh->assertSee('Fresh Heading', false);
        $fresh->assertDontSee('Cached Heading', false);
    }

    public function test_navigation_list_search_filter_sort_and_pagination_stay_server_side(): void
    {
        $owner = $this->owner('owner-list@example.test');
        for ($i = 1; $i <= 16; $i++) {
            NavigationItem::query()->create([
                'menu_group' => 'header',
                'locale' => 'en',
                'label' => sprintf('Nav Row %02d', $i),
                'route_key' => 'home',
                'url' => null,
                'open_in_new_tab' => false,
                'sort_order' => $i,
                'is_enabled' => true,
            ]);
        }
        NavigationItem::query()->create([
            'menu_group' => 'social',
            'locale' => 'en',
            'label' => 'Social Only Row',
            'route_key' => null,
            'url' => 'https://example.com/social-row',
            'open_in_new_tab' => true,
            'sort_order' => 1,
            'is_enabled' => false,
        ]);

        $page = $this->actingAs($owner)->get('/admin/settings/navigation?sort=sort_order');
        $page->assertOk();
        $page->assertSee('Nav Row 01', false);
        $page->assertDontSee('Nav Row 16', false);
        $page->assertDontSee('No navigation items match this search.', false);

        $second = $this->actingAs($owner)->get('/admin/settings/navigation?sort=sort_order&page=2');
        $second->assertOk();
        $second->assertSee('Nav Row 16', false);

        $found = $this->actingAs($owner)->get('/admin/settings/navigation?q=Nav%20Row%2016&sort=label');
        $found->assertOk();
        $found->assertSee('Nav Row 16', false);
        $found->assertDontSee('Nav Row 01', false);

        $empty = $this->actingAs($owner)->get('/admin/settings/navigation?q=zzzz-missing');
        $empty->assertOk();
        $empty->assertSee('No navigation items match this search.', false);

        $social = $this->actingAs($owner)->get('/admin/settings/navigation?group=social&status=disabled');
        $social->assertOk();
        $social->assertSee('Social Only Row', false);
        $social->assertDontSee('Nav Row 01', false);

        $injected = $this->actingAs($owner)->get("/admin/settings/navigation?sort=id);drop%20table%20settings;--&q=' OR 1=1 --");
        $injected->assertOk();
        $this->assertTrue(Schema::hasTable('settings'));
        $this->assertTrue(Schema::hasTable('navigation_items'));
        $this->assertFalse(Schema::hasTable('homepage_settings'));
    }

    public function test_settings_mutations_require_csrf_and_admin_responses_stay_private(): void
    {
        $owner = $this->owner('owner-csrf@example.test');

        $csrfMiddleware = new class(app(), app('encrypter')) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        };
        $session = app('session.store');
        $session->start();
        $untrusted = Request::create('/admin/settings/branding', 'PUT', ['brand_name' => 'Forged']);
        $untrusted->setLaravelSession($session);
        $blocked = false;
        try {
            $csrfMiddleware->handle($untrusted, static fn (): Response => response('ok'));
        } catch (TokenMismatchException) {
            $blocked = true;
        }
        $this->assertTrue($blocked);
        $this->assertDatabaseMissing('settings', ['key' => 'site.brand_name', 'value' => 'Forged']);

        $dashboard = $this->actingAs($owner)->get('/admin');
        $dashboard->assertOk();
        $this->assertPrivateNoStore($dashboard);
        $dashboard->assertHeader('Pragma', 'no-cache');
        $html = $dashboard->getContent();
        $this->assertStringContainsString('noindex, nofollow', $html);
        $this->assertSame(1, substr_count($html, 'assets/css/admin-foundation.css'));
        $this->assertSame(1, substr_count($html, 'assets/js/admin-foundation.js'));
        $this->assertSame(1, substr_count($html, 'jquery.min.js'));
        $this->assertSame(1, substr_count($html, 'bootstrap.min.css'));
        $this->assertSame(1, substr_count($html, 'bootstrap.bundle.min.js'));
        $this->assertStringNotContainsString('assets/css/app.css', $html);
        $this->assertStringNotContainsString('tailwindcss', $html);
        $this->assertStringNotContainsString((string) config('app.key'), $html);
        $this->assertStringNotContainsString('$2y$', $html);

        $branding = $this->actingAs($owner)->get('/admin/settings/branding');
        $this->assertPrivateNoStore($branding);
        $branding->assertSee('name="_token"', false);
    }

    public function test_login_logout_and_public_foundation_do_not_regress(): void
    {
        $owner = $this->owner('owner-login@example.test');

        $this->followingRedirects()
            ->from('/admin/login')
            ->post('/admin/login', [
                'email' => $owner->email,
                'password' => 'Wrong-Password-123!',
            ])
            ->assertOk()
            ->assertSee(AdminAuthService::GENERIC_LOGIN_ERROR, false);
        $this->assertGuest();

        $this->post('/admin/login', [
            'email' => $owner->email,
            'password' => self::STRONG_PASSWORD,
        ])->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->get('/admin')->assertRedirect('/admin/login');

        $public = $this->get('/');
        $public->assertOk();
        $public->assertSee(config('app.name'), false);
        $public->assertSee('assets/vendor/bootstrap/bootstrap.min.css', false);
        $public->assertSee('assets/vendor/jquery/jquery.min.js', false);
        $public->assertSee('assets/vendor/bootstrap/bootstrap.bundle.min.js', false);
        $public->assertSee('assets/css/app.css', false);
        $public->assertSee('assets/js/app.js', false);
        $public->assertDontSee('admin-foundation.css', false);
        $public->assertDontSee('tailwindcss', false);
        $public->assertDontSee('NotFoundHttpException', false);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function branding(array $overrides = []): array
    {
        return array_merge([
            'brand_name' => 'Harbor Desk',
            'tagline' => 'Verified reporting',
            'copyright_text' => 'Copyright Harbor Desk',
            'logo_media_id' => '',
            'favicon_media_id' => '',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function homepage(array $overrides = []): array
    {
        $sections = [];
        foreach (['hero', 'categories', 'stories', 'news', 'latest-news', 'all-news'] as $key) {
            $sections[$key] = ['visible' => '1'];
        }
        foreach (['stories', 'news', 'latest-news', 'all-news'] as $key) {
            $sections[$key]['title'] = '';
        }
        foreach (['stories', 'latest-news', 'all-news'] as $key) {
            $sections[$key]['see_all'] = '';
        }

        $base = [
            'hero_heading' => 'Desk Heading',
            'hero_supporting_text' => 'Supporting desk copy',
            'search_label' => 'Find',
            'search_placeholder' => 'Search articles',
            'search_button_label' => 'Look up',
            'sections' => $sections,
        ];

        return array_replace_recursive($base, $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function navigationItem(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Home Desk',
            'menu_group' => 'header',
            'locale' => 'en',
            'destination_type' => 'route',
            'route_key' => 'home',
            'category_slug' => '',
            'external_url' => '',
            'sort_order' => 1,
            'is_enabled' => '1',
            'open_in_new_tab' => '0',
        ], $overrides);
    }

    private function assertPrivateNoStore(TestResponse $response): void
    {
        $header = (string) $response->headers->get('Cache-Control');
        foreach (['no-store', 'no-cache', 'must-revalidate', 'private'] as $directive) {
            $this->assertStringContainsString($directive, $header);
        }
        $this->assertStringNotContainsString('public', $header);
    }

    private function owner(string $email): User
    {
        return $this->createUserWithRole('owner', 'Phase 07 Owner', $email);
    }

    private function userWithPermission(string $email, string $permissionKey, string $roleKey, string $roleName): User
    {
        $role = Role::query()->create([
            'key' => $roleKey,
            'name' => $roleName,
            'description' => null,
            'is_system' => false,
        ]);
        $permission = Permission::query()->where('key', $permissionKey)->firstOrFail();
        $role->permissions()->attach($permission->getKey(), ['created_at' => now()]);

        $user = new User([
            'name' => $roleName,
            'email' => $email,
            'password' => self::STRONG_PASSWORD,
        ]);
        $user->forceFill([
            'status' => UserStatus::Active->value,
            'email_verified_at' => now(),
        ])->save();
        $user->roles()->attach($role->getKey(), ['created_at' => now()]);

        return $user->fresh(['roles']) ?? $user;
    }

    private function createUserWithRole(string $roleKey, string $name, string $email): User
    {
        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => self::STRONG_PASSWORD,
        ]);
        $user->forceFill([
            'status' => UserStatus::Active->value,
            'email_verified_at' => now(),
        ])->save();
        $role = Role::query()->where('key', $roleKey)->firstOrFail();
        $user->roles()->attach($role->getKey(), ['created_at' => now()]);

        return $user->fresh(['roles']) ?? $user;
    }
}
