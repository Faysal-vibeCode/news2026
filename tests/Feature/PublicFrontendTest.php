<?php

namespace Tests\Feature;

use App\Enums\AdPlacementType;
use App\Enums\ArticleContentType;
use App\Enums\ArticleStatus;
use App\Enums\MediaRightsStatus;
use App\Enums\MediaVisibility;
use App\Enums\PageStatus;
use App\Enums\VerificationStatus;
use App\Http\Middleware\EnsureLocaleContext;
use App\Models\AdPlacement;
use App\Models\Article;
use App\Models\ArticleSource;
use App\Models\ArticleTranslation;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Locale;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\PageTranslation;
use App\Models\User;
use App\Services\SiteConfigurationService;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Tests\TestCase;

/**
 * Public frontend rendering, visibility, and integration checks (P06-T01..T36).
 */
class PublicFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('news_app_test', DB::connection()->getDatabaseName());
    }

    public function test_p06_t01_t02_homepage_renders_foundation_layout_without_demo_markup(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee(config('app.name'), false);
        $response->assertSee('assets/vendor/bootstrap/bootstrap.min.css', false);
        $response->assertSee('assets/vendor/jquery/jquery.min.js', false);
        $response->assertSee('assets/vendor/bootstrap/bootstrap.bundle.min.js', false);
        $response->assertSee('assets/css/app.css', false);
        $response->assertSee('assets/js/app.js', false);
        $response->assertSee('Skip to content', false);
        $response->assertSee('id="main"', false);
        $response->assertSee('site-header', false);
        $response->assertSee('site-footer', false);
        $response->assertDontSee('tailwindcss', false);
        $response->assertDontSee('fonts.bunny.net', false);
        $response->assertDontSee('Daily News Portal', false);
        $response->assertDontSee('Northstar News', false);
        $response->assertDontSee('newsroom@example.com', false);
        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    public function test_p06_t03_t04_t05_brand_navigation_and_hero_come_from_settings(): void
    {
        $locale = $this->locale();
        $this->setting('site.brand_name', 'Harbor Desk', 'branding');
        $this->setting('site.hero_heading', 'Find the verified desk');
        $this->setting('site.hero_supporting_text', 'Published reporting only.');
        $this->setting('site.search_button_label', 'Look up');
        NavigationItem::query()->create([
            'menu_group' => 'header',
            'locale' => $locale->code,
            'label' => 'Latest Desk',
            'route_key' => 'latest-news',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Harbor Desk', false);
        $response->assertSee('Latest Desk', false);
        $response->assertSee(route('latest-news.index'), false);
        $response->assertSee('Find the verified desk', false);
        $response->assertSee('Published reporting only.', false);
        $response->assertSee('Look up', false);
        $response->assertSee('name="q"', false);
        $response->assertSee(route('search.index'), false);
    }

    public function test_p06_t06_t08_search_returns_published_matches_and_empty_states(): void
    {
        [$locale, $category, $user] = $this->desk();
        $this->publish($locale, $category, $user, 'Harbor Flood Update', 'harbor-flood');
        $this->publish($locale, $category, $user, 'Unrelated Desk Note', 'unrelated-note', [], [
            'body' => '<p>UNIQUEBODYTOKEN should not be searchable.</p>',
            'summary' => 'A different summary.',
        ]);

        $this->get('/search?q=Harbor+Flood')
            ->assertOk()
            ->assertSee('Harbor Flood Update', false)
            ->assertDontSee('Unrelated Desk Note', false);

        $this->get('/search?q=UNIQUEBODYTOKEN')
            ->assertOk()
            ->assertSee('No published articles match your search.', false)
            ->assertDontSee('Unrelated Desk Note', false);

        $this->get('/search')
            ->assertOk()
            ->assertSee('Enter a search term to find published articles.', false);

        $this->get('/search?q=')
            ->assertOk()
            ->assertSee('Enter a search term to find published articles.', false);
    }

    public function test_p06_t07_t29_t31_invalid_xss_and_injection_queries_stay_safe(): void
    {
        [$locale, $category, $user] = $this->desk();
        $this->publish($locale, $category, $user, 'Visible Harbor Note', 'visible-harbor', [], [
            'summary' => '100% verified harbor note',
        ]);
        $draft = Article::factory()->create([
            'author_id' => $user->id,
            'category_id' => $category->id,
            'status' => ArticleStatus::Draft,
            'verification_status' => VerificationStatus::Pending,
        ]);
        ArticleTranslation::factory()->create([
            'article_id' => $draft->id,
            'locale' => $locale->code,
            'slug' => 'hidden-draft-query',
            'headline' => 'HIDDEN DRAFT QUERY',
        ]);

        $this->get('/search?q=' . str_repeat('a', 121))->assertStatus(422);
        $this->get('/search?page=0')->assertStatus(422);

        $xss = $this->get('/search?q=' . urlencode('<script>alert(1)</script>'));
        $xss->assertOk();
        $xss->assertDontSee('<script>alert(1)</script>', false);
        $xss->assertSee('<script>alert(1)</script>');

        $injection = $this->get('/search?q=' . urlencode("' OR 1=1 --"));
        $injection->assertOk();
        $injection->assertDontSee('HIDDEN DRAFT QUERY', false);
        $injection->assertDontSee('SQLSTATE', false);

        $this->get('/search?q=' . urlencode('100%'))
            ->assertOk()
            ->assertSee('Visible Harbor Note', false);
    }

    public function test_p06_t09_t10_t20_category_navigation_filters_published_articles(): void
    {
        [$locale, $category, $user] = $this->desk();
        $other = $this->category($locale, 'Markets Desk', 'markets-desk', 2);
        $this->publish($locale, $category, $user, 'City Hall Brief', 'city-hall-brief');
        $this->publish($locale, $other, $user, 'Markets Open Note', 'markets-open-note');
        $inactive = Category::factory()->create([
            'default_name' => 'Closed Desk',
            'slug' => 'closed-desk',
            'is_active' => false,
        ]);
        CategoryTranslation::factory()->create([
            'category_id' => $inactive->id,
            'locale' => $locale->code,
            'name' => 'Closed Desk',
            'slug' => 'closed-desk',
            'is_active' => false,
        ]);

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('City Desk', false);
        $home->assertSee(route('category.show', ['slug' => 'city-desk']), false);
        $home->assertDontSee('Closed Desk', false);

        $this->get('/category/city-desk')
            ->assertOk()
            ->assertSee('City Hall Brief', false)
            ->assertDontSee('Markets Open Note', false)
            ->assertSee('<h1', false);

        $this->get('/category/markets-desk')
            ->assertOk()
            ->assertSee('Markets Open Note', false)
            ->assertDontSee('City Hall Brief', false);

        $empty = $this->category($locale, 'Empty Desk', 'empty-desk', 3);
        $this->get('/category/' . $empty->slug)
            ->assertOk()
            ->assertSee('No published articles are in this category.', false);

        $this->get('/category/closed-desk')->assertNotFound();
        $this->get('/category/missing-desk')->assertNotFound();
    }

    public function test_p06_t11_t12_t13_stories_featured_and_latest_order_use_publication_time(): void
    {
        [$locale, $category, $user] = $this->desk();
        $this->publish($locale, $category, $user, 'Story Alpha', 'story-alpha', [
            'is_story' => true,
            'published_at' => now()->utc()->subHours(3),
        ]);
        $this->publish($locale, $category, $user, 'Featured Alpha', 'featured-alpha', [
            'is_featured' => true,
            'published_at' => now()->utc()->subHours(2),
        ]);
        $this->publish($locale, $category, $user, 'Older Desk Item', 'older-desk-item', [
            'published_at' => now()->utc()->subHour(),
        ]);
        $this->publish($locale, $category, $user, 'Newer Desk Item', 'newer-desk-item', [
            'published_at' => now()->utc()->subMinutes(5),
        ]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('Story Alpha', $html);
        $this->assertStringContainsString('Featured Alpha', $html);
        $this->assertStringNotContainsString('No stories are published.', $html);
        $this->assertStringNotContainsString('No featured article is published.', $html);
        $this->assertLessThan(strpos($html, 'Older Desk Item'), strpos($html, 'Newer Desk Item'));
    }

    public function test_p06_t14_all_news_paginates_without_tailwind_markup(): void
    {
        [$locale, $category, $user] = $this->desk();

        for ($index = 1; $index <= 13; $index++) {
            $headline = $index === 13 ? 'Newest Paged Item' : ($index === 1 ? 'Oldest Paged Item' : 'Middle Paged Item ' . $index);
            $this->publish($locale, $category, $user, $headline, 'paged-article-' . $index, [
                'published_at' => now()->utc()->subMinutes(20 - $index),
            ]);
        }

        $first = $this->get('/all-news');
        $first->assertOk();
        $first->assertSee('Newest Paged Item', false);
        $first->assertDontSee('Oldest Paged Item', false);
        $first->assertSee('page=2', false);
        $first->assertDontSee('tailwindcss', false);

        $second = $this->get('/all-news?page=2');
        $second->assertOk();
        $second->assertSee('Oldest Paged Item', false);
        $second->assertDontSee('Newest Paged Item', false);
    }

    public function test_p06_t15_t30_article_detail_renders_safe_body_sources_and_related_items(): void
    {
        [$locale, $category, $user] = $this->desk();
        $article = $this->publish($locale, $category, $user, 'Detail Harbor Headline', 'detail-harbor', [
            'is_ai_assisted' => true,
            'ai_disclosure_label' => 'Prepared with newsroom review.',
            'published_at' => now()->utc()->subHours(2),
            'last_significant_corrected_at' => now()->utc()->subHour(),
            'correction_reason' => 'Corrected the harbor figure.',
        ], [
            'body' => '<p>Safe paragraph</p><script>alert(1)</script><a href="javascript:alert(1)">Click</a>',
            'summary' => 'Harbor detail summary',
        ]);
        ArticleSource::factory()->create([
            'article_id' => $article->id,
            'publisher_name' => 'Harbor Wire',
            'url' => 'https://example.test/harbor-wire',
            'verification_status' => VerificationStatus::Verified,
            'evidence_excerpt' => 'PRIVATE EVIDENCE EXCERPT',
            'verification_notes' => 'PRIVATE VERIFICATION NOTE',
        ]);
        $this->publish($locale, $category, $user, 'Related Harbor Note', 'related-harbor');

        $response = $this->get('/news/detail-harbor');
        $response->assertOk();
        $response->assertSee('Detail Harbor Headline', false);
        $response->assertSee('Ada Writer', false);
        $response->assertSee('<p>Safe paragraph</p>', false);
        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertDontSee('javascript:', false);
        $response->assertSee('Harbor Wire', false);
        $response->assertSee('https://example.test/harbor-wire', false);
        $response->assertSee('noopener noreferrer', false);
        $response->assertDontSee('PRIVATE EVIDENCE EXCERPT', false);
        $response->assertDontSee('PRIVATE VERIFICATION NOTE', false);
        $response->assertSee('Corrected the harbor figure.', false);
        $response->assertSee('Prepared with newsroom review.', false);
        $response->assertSee('Related Harbor Note', false);
        $response->assertSee('NewsArticle', false);
        $response->assertSee('application/ld+json', false);
        $response->assertDontSee('name="message"', false);
    }

    public function test_p06_t16_t17_t18_t19_t32_unavailable_articles_are_not_public(): void
    {
        [$locale, $category, $user] = $this->desk();
        $this->publish($locale, $category, $user, 'Public Harbor Item', 'public-harbor-item');

        $this->hidden($locale, $category, $user, 'Draft Harbor Item', 'draft-harbor-item', [
            'status' => ArticleStatus::Draft,
            'verification_status' => VerificationStatus::Pending,
            'published_at' => null,
        ]);
        $this->hidden($locale, $category, $user, 'Future Harbor Item', 'future-harbor-item', [
            'published_at' => now()->utc()->addDay(),
        ]);
        $this->hidden($locale, $category, $user, 'Withdrawn Harbor Item', 'withdrawn-harbor-item', [
            'status' => ArticleStatus::Withdrawn,
        ]);
        $this->hidden($locale, $category, $user, 'Unverified Harbor Item', 'unverified-harbor-item', [
            'verification_status' => VerificationStatus::Pending,
        ]);
        $this->hidden($locale, $category, $user, 'Expired Story Item', 'expired-story-item', [
            'is_story' => true,
            'story_expires_at' => now()->utc()->subMinute(),
        ]);

        $home = $this->get('/')->assertOk();
        $home->assertSee('Public Harbor Item', false);
        $home->assertDontSee('Draft Harbor Item', false);
        $home->assertDontSee('Future Harbor Item', false);
        $home->assertDontSee('Withdrawn Harbor Item', false);
        $home->assertDontSee('Unverified Harbor Item', false);
        $home->assertDontSee('Expired Story Item', false);

        foreach (
            [
                'missing-harbor-item',
                'draft-harbor-item',
                'future-harbor-item',
                'withdrawn-harbor-item',
                'unverified-harbor-item',
                'expired-story-item',
            ] as $slug
        ) {
            $this->get('/news/' . $slug)
                ->assertNotFound()
                ->assertDontSee('NotFoundHttpException', false)
                ->assertDontSee('SQLSTATE', false);
        }
    }

    public function test_p06_t21_t22_t33_published_pages_render_and_unpublished_pages_do_not(): void
    {
        $locale = $this->locale();
        $about = Page::factory()->create(['route_key' => 'about', 'status' => PageStatus::Published]);
        PageTranslation::factory()->create([
            'page_id' => $about->id,
            'locale' => $locale->code,
            'title' => 'About the desk',
            'slug' => 'about',
            'body_sanitized' => '<p>About body text.</p><script>alert(2)</script>',
        ]);
        $contact = Page::factory()->create(['route_key' => 'contact', 'status' => PageStatus::Published]);
        PageTranslation::factory()->create([
            'page_id' => $contact->id,
            'locale' => $locale->code,
            'title' => 'Contact',
            'slug' => 'contact',
            'body_sanitized' => '   ',
        ]);
        Page::factory()->create(['route_key' => 'privacy-policy', 'status' => PageStatus::Draft]);
        $faq = Page::factory()->create(['route_key' => 'faq', 'status' => PageStatus::Published]);
        PageTranslation::factory()->create([
            'page_id' => $faq->id,
            'locale' => $locale->code,
            'title' => 'Questions',
            'slug' => 'faq',
            'body_sanitized' => '<p>FAQ introduction.</p>',
        ]);
        PageSection::query()->create([
            'page_id' => $faq->id,
            'section_key' => 'faq',
            'locale_scope' => 'global',
            'is_enabled' => true,
            'settings_json' => [
                'items' => [
                    ['question' => 'What is published?', 'answer' => '<script>bad()</script>A published answer.'],
                ],
            ],
        ]);

        $this->get('/about')
            ->assertOk()
            ->assertSee('About the desk', false)
            ->assertSee('<p>About body text.</p>', false)
            ->assertDontSee('<script>alert(2)</script>', false);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('Published text for this page is not available yet.', false)
            ->assertDontSee('name="message"', false)
            ->assertDontSee('<form', false);

        $this->get('/privacy-policy')->assertNotFound();
        $this->get('/terms')->assertNotFound();

        $faqResponse = $this->get('/faq')->assertOk();
        $faqResponse->assertSee('What is published?', false);
        $faqResponse->assertSee('A published answer.', false);
        $faqResponse->assertDontSee('<script>bad()</script>', false);

        $this->from(route('home'))
            ->post(route('locale.switch'), ['locale' => 'zz'])
            ->assertNotFound();
    }

    public function test_p06_t23_t24_footer_and_social_links_render_only_when_configured(): void
    {
        $locale = $this->locale();
        $this->setting('site.public_email', 'desk@example.test');
        $this->setting('site.public_phone', '555-0100');
        $this->setting('site.copyright_text', 'Copyright Harbor Desk');
        $this->setting('site.public_email', 'not-an-email', 'contact', 'site.invalid_email');
        NavigationItem::query()->create([
            'menu_group' => 'footer',
            'locale' => $locale->code,
            'label' => 'Stories Desk',
            'route_key' => 'stories',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);
        $privacy = Page::factory()->create(['route_key' => 'privacy-policy', 'status' => PageStatus::Published]);
        PageTranslation::factory()->for($privacy)->create(['locale' => $locale->code, 'slug' => 'privacy-policy']);
        NavigationItem::query()->create([
            'menu_group' => 'legal',
            'locale' => $locale->code,
            'label' => 'Privacy Desk',
            'route_key' => 'privacy-policy',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);
        NavigationItem::query()->create([
            'menu_group' => 'social',
            'locale' => $locale->code,
            'label' => 'Wire Desk',
            'url' => 'https://x.com/wire_desk',
            'open_in_new_tab' => true,
            'sort_order' => 1,
            'is_enabled' => true,
        ]);
        NavigationItem::query()->create([
            'menu_group' => 'social',
            'locale' => $locale->code,
            'label' => 'Invalid legacy webhook',
            'url' => 'https://discord.com/api/webhooks/111/fixture-secret',
            'sort_order' => 2,
            'is_enabled' => true,
        ]);

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Stories Desk', false);
        $response->assertSee(route('stories.index'), false);
        $response->assertSee('Privacy Desk', false);
        $response->assertSee('Wire Desk', false);
        $response->assertSee('https://x.com/wire_desk', false);
        $response->assertDontSee('fixture-secret', false);
        $response->assertSee('rel="noopener noreferrer"', false);
        $response->assertSee('mailto:desk@example.test', false);
        $response->assertSee('555-0100', false);
        $response->assertSee('Copyright Harbor Desk', false);
        $response->assertDontSee('not-an-email', false);
        $response->assertDontSee('twitter.com', false);
        $response->assertDontSee('facebook.com', false);
    }

    public function test_p06_t25_public_media_renders_and_private_media_does_not(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('tests/cleared.webp', 'image');

        [$locale, $category, $user] = $this->desk();
        $publicMedia = Media::factory()->create([
            'disk' => 'public',
            'storage_key' => 'tests/cleared.webp',
            'mime_type' => 'image/webp',
            'visibility' => MediaVisibility::Public,
            'rights_status' => MediaRightsStatus::Cleared,
            'alt_text' => 'Cleared harbor image',
            'width' => 640,
            'height' => 400,
        ]);
        $privateMedia = Media::factory()->create([
            'disk' => 'local',
            'storage_key' => 'private/secret-harbor.webp',
            'visibility' => MediaVisibility::Private,
            'rights_status' => MediaRightsStatus::Pending,
        ]);
        $this->setting('site.logo_media_id', (string) $publicMedia->id, 'branding');
        $this->publish($locale, $category, $user, 'Image Harbor Item', 'image-harbor-item', [
            'is_featured' => true,
            'featured_media_id' => $publicMedia->id,
        ]);
        $this->publish($locale, $category, $user, 'Hidden Image Item', 'hidden-image-item', [
            'featured_media_id' => $privateMedia->id,
            'published_at' => now()->utc()->subMinute(),
        ]);

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('tests/cleared.webp', false);
        $response->assertSee('Cleared harbor image', false);
        $response->assertSee('fetchpriority="high"', false);
        $response->assertSee('alt=""', false);
        $response->assertDontSee('private/secret-harbor.webp', false);
        $response->assertSee('media-placeholder', false);
    }

    public function test_p06_t26_empty_database_uses_empty_states_and_hides_sections_when_disabled(): void
    {
        $empty = $this->get('/');
        $empty->assertOk();
        $empty->assertSee('No stories are published.', false);
        $empty->assertSee('No featured article is published.', false);
        $empty->assertSee('No articles are published.', false);
        $empty->assertSee('No published articles are available.', false);
        $empty->assertDontSee('E2E Expiring AI News', false);
        $empty->assertDontSee('Prototype', false);

        $locale = $this->locale();
        $home = Page::factory()->create(['route_key' => 'home', 'status' => PageStatus::Published]);
        PageTranslation::factory()->create([
            'page_id' => $home->id,
            'locale' => $locale->code,
            'title' => 'Home',
            'slug' => 'home',
            'body_sanitized' => '',
        ]);
        PageSection::query()->create([
            'page_id' => $home->id,
            'section_key' => 'stories',
            'locale_scope' => 'global',
            'is_enabled' => false,
            'settings_json' => ['title' => 'Stories'],
        ]);

        $hidden = $this->get('/');
        $hidden->assertOk();
        $hidden->assertDontSee('data-section="stories"', false);
        $hidden->assertSee('data-section="hero"', false);
        $hidden->assertSee('data-section="news"', false);
        $hidden->assertDontSee('No stories are published.', false);
    }

    public function test_p06_t27_metadata_is_dynamic_and_non_production_is_not_indexable(): void
    {
        [$locale, $category, $user] = $this->desk();
        $this->publish($locale, $category, $user, 'Indexed Harbor Note', 'indexed-harbor-note', [], [
            'seo_title' => 'Harbor SEO Title',
            'seo_description' => 'Harbor SEO description for the article.',
            'robots_index' => true,
        ]);

        $testing = $this->get('/news/indexed-harbor-note');
        $testing->assertOk();
        $testing->assertSee('Harbor SEO Title — ' . config('app.name'), false);
        $testing->assertSee('Harbor SEO description for the article.', false);
        $testing->assertSee('name="robots" content="noindex, nofollow"', false);
        $testing->assertSee('rel="canonical"', false);

        $original = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->get('/news/indexed-harbor-note')
                ->assertOk()
                ->assertSee('name="robots" content="index, follow"', false);

            $this->get('/search?q=Indexed')
                ->assertOk()
                ->assertSee('name="robots" content="noindex, follow"', false)
                ->assertSee('<link rel="canonical" href="' . route('search.index') . '">', false);
        } finally {
            $this->app['env'] = $original;
        }
    }

    public function test_p06_t28_public_error_pages_keep_status_and_hide_diagnostics(): void
    {
        $missing = $this->get('/missing-public-page');
        $missing->assertNotFound();
        $missing->assertSee('The page you requested is not available.', false);
        $missing->assertSee(config('app.name'), false);
        $missing->assertDontSee('NotFoundHttpException', false);
        $missing->assertDontSee('SQLSTATE', false);
        $missing->assertSee('assets/css/app.css', false);

        config(['app.debug' => false]);
        $handler = $this->app->make(ExceptionHandler::class);

        $forbidden = $handler->render(Request::create('/secret', 'GET'), new AccessDeniedHttpException('hidden'));
        $this->assertSame(403, $forbidden->getStatusCode());
        $this->assertStringContainsString('You do not have permission to view this page.', $forbidden->getContent());
        $this->assertStringNotContainsString('AccessDeniedHttpException', $forbidden->getContent());

        $failure = $handler->render(Request::create('/boom', 'GET'), new RuntimeException('disk secret path'));
        $this->assertSame(500, $failure->getStatusCode());
        $this->assertStringContainsString('The site is temporarily unable to complete this request.', $failure->getContent());
        $this->assertStringNotContainsString('disk secret path', $failure->getContent());
        $this->assertStringNotContainsString('RuntimeException', $failure->getContent());

        $database = $handler->render(
            Request::create('/db', 'GET'),
            new QueryException('mysql', 'select secret_column from users', [], new RuntimeException('SQLSTATE leaked'))
        );
        $this->assertSame(503, $database->getStatusCode());
        $this->assertStringContainsString('The site is temporarily unavailable.', $database->getContent());
        $this->assertStringNotContainsString('secret_column', $database->getContent());
        $this->assertStringNotContainsString('SQLSTATE', $database->getContent());

        $limited = $handler->render(Request::create('/search', 'GET'), new TooManyRequestsHttpException(60, 'slow down'));
        $this->assertSame(429, $limited->getStatusCode());
        $this->assertStringContainsString('Too many requests. Please wait and try again.', $limited->getContent());

        $status = null;
        for ($attempt = 0; $attempt < 31; $attempt++) {
            $status = $this->get('/search')->status();
        }
        $this->assertSame(429, $status);
    }

    public function test_p06_t34_t35_content_and_navigation_updates_appear_without_a_full_cache_flush(): void
    {
        [$locale, $category, $user] = $this->desk();
        $article = $this->publish($locale, $category, $user, 'Original Harbor Headline', 'original-harbor');

        $this->get('/')->assertSee('Original Harbor Headline', false);
        ArticleTranslation::query()->where('article_id', $article->id)->update([
            'headline' => 'Updated Harbor Headline',
            'summary' => 'Updated harbor summary',
        ]);
        $this->get('/')
            ->assertSee('Updated Harbor Headline', false)
            ->assertDontSee('Original Harbor Headline', false);

        $this->get('/')->assertDontSee('Cache Desk Link', false);
        NavigationItem::query()->create([
            'menu_group' => 'header',
            'locale' => $locale->code,
            'label' => 'Cache Desk Link',
            'route_key' => 'all-news',
            'sort_order' => 2,
            'is_enabled' => true,
        ]);
        $this->get('/')->assertSee('Cache Desk Link', false);
    }

    public function test_p06_t36_admin_destination_stays_protected_and_blog_routes_stay_separate(): void
    {
        [$locale, $category, $user] = $this->desk();
        $this->publish($locale, $category, $user, 'Blog Harbor Note', 'blog-harbor-note', [
            'content_type' => ArticleContentType::Blog,
        ]);
        AdPlacement::factory()->create([
            'placement_key' => 'header_banner',
            'placement_type' => AdPlacementType::Banner,
            'is_active' => true,
        ]);

        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/blog/blog-harbor-note')->assertOk()->assertSee('Blog Harbor Note', false);
        $this->get('/news/blog-harbor-note')->assertNotFound();
        $this->get('/blog')->assertOk()->assertSee('Blog Harbor Note', false);
        $this->get('/all-news')->assertOk()->assertDontSee('Blog Harbor Note', false);

        $home = $this->get('/');
        $home->assertOk();
        $home->assertDontSee('header_banner', false);
        $home->assertDontSee('googletag', false);
        $home->assertDontSee('<ins', false);
    }

    public function test_p06_locale_switch_stores_an_active_locale_and_rejects_offsite_returns(): void
    {
        $this->locale();
        Locale::factory()->create([
            'code' => 'bn',
            'name' => 'Bengali',
            'native_name' => 'বাংলা',
            'direction' => 'ltr',
            'is_default' => false,
            'is_active' => true,
        ]);

        $this->get('/')->assertSee('বাংলা', false);

        $this->from(route('stories.index'))
            ->post(route('locale.switch'), ['locale' => 'bn'])
            ->assertRedirect(route('stories.index'));
        $this->assertSame('bn', session(EnsureLocaleContext::SESSION_KEY));

        $this->from('http://evil.test/phish')
            ->post(route('locale.switch'), ['locale' => 'en'])
            ->assertRedirect(route('home'));
    }

    private function locale(): Locale
    {
        return Locale::factory()->create([
            'code' => 'en',
            'name' => 'English',
            'native_name' => 'English',
            'direction' => 'ltr',
            'is_default' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    /**
     * @return array{0: Locale, 1: Category, 2: User}
     */
    private function desk(): array
    {
        $locale = $this->locale();

        return [$locale, $this->category($locale, 'City Desk', 'city-desk', 1), User::factory()->create(['name' => 'Ada Writer'])];
    }

    private function category(Locale $locale, string $name, string $slug, int $sort): Category
    {
        $category = Category::factory()->create([
            'default_name' => $name,
            'slug' => $slug,
            'is_active' => true,
            'sort_order' => $sort,
        ]);
        CategoryTranslation::factory()->create([
            'category_id' => $category->id,
            'locale' => $locale->code,
            'name' => $name,
            'slug' => $slug,
            'is_active' => true,
        ]);

        return $category;
    }

    /**
     * @param  array<string, mixed>  $article
     * @param  array<string, mixed>  $translation
     */
    private function publish(Locale $locale, Category $category, User $user, string $headline, string $slug, array $article = [], array $translation = []): Article
    {
        return $this->hidden($locale, $category, $user, $headline, $slug, array_merge([
            'status' => ArticleStatus::Published,
            'verification_status' => VerificationStatus::Verified,
            'published_at' => now()->utc(),
        ], $article), $translation);
    }

    /**
     * @param  array<string, mixed>  $article
     * @param  array<string, mixed>  $translation
     */
    private function hidden(Locale $locale, Category $category, User $user, string $headline, string $slug, array $article = [], array $translation = []): Article
    {
        $record = Article::factory()->create(array_merge([
            'author_id' => $user->id,
            'category_id' => $category->id,
            'content_type' => ArticleContentType::News,
            'status' => ArticleStatus::Published,
            'verification_status' => VerificationStatus::Verified,
            'published_at' => now()->utc(),
        ], $article));

        ArticleTranslation::factory()->create(array_merge([
            'article_id' => $record->id,
            'locale' => $locale->code,
            'slug' => $slug,
            'headline' => $headline,
            'summary' => $headline . ' summary',
            'body' => '<p>' . $headline . ' body</p>',
            'robots_index' => true,
            'verification_status' => VerificationStatus::Verified,
        ], $translation));

        return $record;
    }

    private function setting(string $key, string $value, string $group = 'content', ?string $overrideKey = null): void
    {
        $this->app->make(SiteConfigurationService::class)->upsertSetting($overrideKey ?? $key, $value, [
            'group' => $group,
            'scope_key' => 'global',
            'is_public' => true,
        ]);
    }
}
