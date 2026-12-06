<?php

namespace Tests\Feature;

use App\Enums\ArticleContentType;
use App\Enums\ArticleStatus;
use App\Enums\PageStatus;
use App\Enums\VerificationStatus;
use App\Http\Middleware\EnsureLocaleContext;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Locale;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Permission;
use App\Models\Redirect;
use App\Models\Role;
use App\Models\User;
use App\Services\SiteConfigurationService;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class TechnicalSeoTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGIN = 'https://newspaper.example';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('news_app_test', DB::connection()->getDatabaseName());
        config(['app.url' => self::ORIGIN, 'seo.publisher_name' => null]);
        Locale::factory()->create(['code' => 'en', 'is_active' => true, 'is_default' => true]);
        Locale::factory()->create(['code' => 'bn', 'is_active' => true, 'is_default' => false]);
    }

    public function test_canonical_social_and_structured_data_use_the_approved_origin_and_public_locale(): void
    {
        $translation = $this->article('original-news', 'en');
        CategoryTranslation::query()->create([
            'category_id' => $translation->article->category_id, 'locale' => 'bn',
            'name' => 'বাংলা সংবাদ', 'slug' => 'bangla-category', 'is_active' => true,
        ]);
        ArticleTranslation::factory()->for($translation->article)->create([
            'locale' => 'bn', 'slug' => 'bangla-news', 'headline' => 'বাংলা সংবাদ',
            'robots_index' => true, 'verification_status' => VerificationStatus::Verified,
            'canonical_url' => 'https://untrusted.example/bangla-news',
        ]);
        $response = $this->get('http://untrusted.example/news/bangla-news?locale=bn&utm_source=fixture', [
            'X-Forwarded-Host' => 'another-untrusted.example',
        ])->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $canonical = self::ORIGIN.'/news/bangla-news?locale=bn';
        $response->assertSee('<link rel="canonical" href="'.$canonical.'">', false)
            ->assertSee('<meta property="og:url" content="'.$canonical.'">', false);
        preg_match_all('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $response->getContent(), $scripts);
        [$article, $breadcrumbs] = array_map(fn ($script) => json_decode($script, true, flags: JSON_THROW_ON_ERROR), $scripts[1]);
        $this->assertSame('NewsArticle', $article['@type']);
        $this->assertSame($canonical, $article['mainEntityOfPage']);
        $this->assertArrayNotHasKey('publisher', $article);
        $this->assertSame($translation->article->author->name, $article['author']['name']);
        $this->assertSame('BreadcrumbList', $breadcrumbs['@type']);
        $this->assertSame(self::ORIGIN.'/category/bangla-category?locale=bn', $breadcrumbs['itemListElement'][0]['item']);
        $this->get('/news/bangla-news?locale=unknown')->assertNotFound();
        $this->get('/news/bangla-news?locale[]=bn')->assertNotFound();
        $this->get('/news/bangla-news')->assertNotFound();
    }

    public function test_sitemap_and_rss_exclude_unpublished_unverified_noindex_and_duplicate_urls(): void
    {
        $a = $this->article('public-news', 'en');
        $a->update(['headline' => 'News & analysis']);
        $this->article('future-news', 'en')->article->update(['published_at' => now()->addDay()]);
        $this->article('draft-news', 'en')->article->update(['status' => ArticleStatus::Draft]);
        $this->article('unverified-news', 'en')->update(['verification_status' => VerificationStatus::Pending]);
        $this->article('not-indexed', 'en')->update(['robots_index' => false]);
        $this->article('duplicate-news', 'en')->update(['canonical_url' => self::ORIGIN.'/news/public-news']);
        $this->article('local-news', 'bn');

        $index = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertNotFalse(simplexml_load_string($index));
        $this->assertStringContainsString(self::ORIGIN.'/sitemaps/en/articles/1.xml', $index);
        $part = $this->get('/sitemaps/en/articles/1.xml')->assertOk()->getContent();
        $xml = simplexml_load_string($part);
        $this->assertCount(1, $xml->url);
        $this->assertSame(self::ORIGIN.'/news/public-news', (string) $xml->url[0]->loc);
        $this->get('/sitemaps/en/articles/2.xml')->assertNotFound();
        $this->get('/sitemaps/bn/articles/1.xml')->assertSee('/news/local-news?locale=bn', false);

        $rss = simplexml_load_string($this->get('/rss.xml')->assertOk()->getContent());
        $this->assertCount(1, $rss->channel->item);
        $this->assertSame('News & analysis', (string) $rss->channel->item[0]->title);
        $this->get('/rss.xml?locale=bn')->assertSee('/news/local-news?locale=bn', false)->assertDontSee('public-news', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertDontSee('Sitemap:');
        app()['env'] = 'production';
        $this->get(self::ORIGIN.'/robots.txt', ['X-Forwarded-Host' => 'untrusted.example'])
            ->assertSee('Sitemap: '.self::ORIGIN.'/sitemap.xml');
        $this->get('https://untrusted.example/robots.txt')->assertStatus(400);
    }

    public function test_paginated_urls_normalize_unrelated_parameters_and_keep_their_own_canonical(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            $this->article('batch-'.$i, 'en');
        }
        $this->get('/all-news?page=2&utm_source=fixture')->assertOk()
            ->assertSee('<link rel="canonical" href="'.self::ORIGIN.'/all-news?page=2">', false)
            ->assertSee('All News · Page 2', false)
            ->assertDontSee('utm_source', false);
        $this->get('/all-news?page=1')->assertOk()
            ->assertSee('<link rel="canonical" href="'.self::ORIGIN.'/all-news">', false)
            ->assertDontSee('All News · Page 1', false);
        $this->get('/all-news?page=3')->assertNotFound();
        $this->get('/all-news?page[]=2')->assertStatus(400);
    }

    public function test_blog_schema_uses_reviewed_publisher_identity_and_rejects_private_canonicals(): void
    {
        $post = $this->article('verified-blog', 'en');
        $post->article->update(['content_type' => ArticleContentType::Blog]);
        $post->update(['canonical_url' => self::ORIGIN.'/admin/login']);
        config(['seo.publisher_name' => 'Fixture Publisher']);
        $page = $this->get('/blog/verified-blog')->assertOk()
            ->assertSee('<link rel="canonical" href="'.self::ORIGIN.'/blog/verified-blog">', false);
        preg_match('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $page->getContent(), $script);
        $schema = json_decode($script[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('BlogPosting', $schema['@type']);
        $this->assertSame('Fixture Publisher', $schema['publisher']['name']);
        $this->assertSame(self::ORIGIN.'/blog/verified-blog', $schema['mainEntityOfPage']);
    }

    public function test_content_redirects_only_reach_a_public_destination_in_the_same_section_and_locale(): void
    {
        $this->article('published-story', 'en');
        foreach ([
            'old-story' => '/news/published-story',
            'outside-story' => '//untrusted.example',
            'private-story' => '/admin/login',
            'missing-story' => '/news/not-published',
            'chain-story' => '/news/old-story',
            'loop-story' => '/news/loop-story',
        ] as $old => $destination) {
            Redirect::query()->create([
                'locale' => 'en', 'old_path' => '/news/'.$old,
                'destination_path' => $destination, 'status_code' => 301, 'is_active' => true,
            ]);
        }
        $this->get('/news/old-story')->assertStatus(301)->assertRedirect(self::ORIGIN.'/news/published-story');
        foreach (['outside-story', 'private-story', 'missing-story', 'chain-story', 'loop-story'] as $slug) {
            $this->get('/news/'.$slug)->assertNotFound();
        }
        $this->get('/news/old-story?locale=bn')->assertNotFound();
    }

    public function test_redirect_settings_require_permission_and_audit_the_single_mapping(): void
    {
        $this->seed(FoundationReferenceSeeder::class);
        $this->article('real-destination', 'en');
        $url = '/admin/settings/seo/redirects';
        $input = ['redirect_locale' => 'en', 'old_path' => '/news/old-link', 'destination_path' => '/news/real-destination', 'status_code' => 308, 'redirect_active' => 1];
        $this->putJson($url, $input)->assertUnauthorized();
        $editorRole = Role::query()->where('key', 'editor')->sole();
        $editorRole->permissions()->attach(Permission::query()->where('key', 'articles.manage')->sole()->id);
        $editor = User::factory()->create();
        $editor->roles()->attach($editorRole);
        $this->actingAs($editor)->putJson($url, $input)->assertForbidden();

        $owner = User::factory()->create();
        $owner->roles()->attach(Role::query()->where('key', 'owner')->sole());
        $this->actingAs($owner)->putJson($url, array_replace($input, ['destination_path' => '//external.example']))
            ->assertUnprocessable()->assertJsonValidationErrors('destination_path');
        $this->put($url, $input)->assertRedirect(route('admin.settings.search-defaults'));
        $this->get('/news/old-link')->assertStatus(308);
        $this->put($url, array_replace($input, ['redirect_active' => 0]))->assertRedirect(route('admin.settings.search-defaults'));
        $this->get('/news/old-link')->assertNotFound();
        $this->assertDatabaseCount('redirects', 1);
        $this->assertDatabaseHas('audit_logs', ['action' => 'seo.redirect.saved', 'actor_id' => $owner->id]);
    }

    public function test_audit_production_host_and_forwarded_host_boundary(): void
    {
        app()['env'] = 'production';
        TrustProxies::at('127.0.0.1');
        try {
            $this->get(self::ORIGIN.'/', ['X-Forwarded-Host' => 'wrong.example'])
                ->assertOk()
                ->assertSee('<link rel="canonical" href="'.self::ORIGIN.'/">', false)
                ->assertDontSee('wrong.example', false);
            $this->get('https://wrong.example/robots.txt', ['X-Forwarded-Host' => 'newspaper.example'])->assertStatus(400);
        } finally {
            TrustProxies::flushState();
        }
    }

    public function test_audit_language_switch_resolves_an_equivalent_and_drops_unsafe_return_origins(): void
    {
        $story = $this->article('english-slug', 'en')->article;
        ArticleTranslation::factory()->for($story)->create([
            'locale' => 'bn', 'slug' => 'bangla-slug', 'verification_status' => VerificationStatus::Verified,
        ]);
        $this->from(self::ORIGIN.'/news/english-slug?locale=en')
            ->post(self::ORIGIN.'/locale', ['locale' => 'bn'])
            ->assertRedirect(self::ORIGIN.'/news/bangla-slug?locale=bn');
        $this->withSession([EnsureLocaleContext::SESSION_KEY => 'bn'])
            ->get(self::ORIGIN.'/news/bangla-slug?locale[]=en')->assertNotFound();
        $this->get(self::ORIGIN.'/news/english-slug?locale=en')->assertOk()->assertSee('lang="en"', false);
        $this->from('http://newspaper.example:8080/news/english-slug')
            ->post(self::ORIGIN.'/locale', ['locale' => 'bn'])
            ->assertRedirect(self::ORIGIN.'/?locale=bn');
    }

    public function test_audit_sitemap_dates_and_feed_text_survive_legacy_control_characters(): void
    {
        $entry = $this->article('fresh-news', 'en');
        $entry->update(['headline' => "Clean & useful\x01", 'summary' => "First\x07 <b>paragraph</b>"]);
        $article = $entry->article;
        $article->update(['last_significant_corrected_at' => now()->addDay()]);
        $this->article('stale-story', 'en')->article->update(['story_expires_at' => now()->subMinute()]);
        $this->article('withdrawn-story', 'en')->article->update(['status' => ArticleStatus::Withdrawn]);

        $sitemap = simplexml_load_string($this->get('/sitemaps/en/articles/1.xml')->assertOk()->getContent());
        $this->assertCount(1, $sitemap->url);
        $this->assertSame($article->published_at->toAtomString(), (string) $sitemap->url[0]->lastmod);

        $feed = $this->withSession([EnsureLocaleContext::SESSION_KEY => 'bn'])->get('/rss.xml')->assertOk();
        $rss = simplexml_load_string($feed->getContent());
        $this->assertSame('Clean & useful', (string) $rss->channel->item[0]->title);
        $this->assertSame('First paragraph', (string) $rss->channel->item[0]->description);
    }

    public function test_audit_unpublished_legal_links_are_hidden_and_published_copy_supplies_metadata(): void
    {
        $page = Page::factory()->create(['route_key' => 'about', 'status' => PageStatus::Draft]);
        PageTranslation::factory()->for($page)->create([
            'locale' => 'en', 'title' => 'About the newsroom', 'slug' => 'about',
            'body_sanitized' => '<p>We publish local reporting.</p><p>Our editors verify sources.</p>',
            'seo_title' => null, 'seo_description' => null,
        ]);
        NavigationItem::query()->create([
            'menu_group' => 'footer', 'locale' => 'en', 'label' => 'About our newsroom',
            'route_key' => 'about', 'sort_order' => 1, 'is_enabled' => true,
        ]);
        $this->get('/')->assertOk()->assertDontSee('About our newsroom');
        $page->update(['status' => PageStatus::Published]);
        app(SiteConfigurationService::class)->invalidatePublicConfigCache('en');

        $this->get('/')->assertOk()->assertSee('href="'.self::ORIGIN.'/about"', false);
        $this->get('/about')->assertOk()
            ->assertSee('<meta name="description" content="We publish local reporting. Our editors verify sources.">', false)
            ->assertSee('<meta name="twitter:title"', false);
    }

    public function test_audit_custom_and_category_routes_use_the_stored_localized_slug(): void
    {
        $page = Page::factory()->create(['route_key' => 'page.local-guide', 'status' => PageStatus::Published]);
        PageTranslation::factory()->for($page)->create(['locale' => 'en', 'slug' => 'local-guide']);
        $this->get('/pages/LOCAL-GUIDE')->assertOk()
            ->assertSee('<link rel="canonical" href="'.self::ORIGIN.'/pages/local-guide">', false);

        Category::factory()->create(['slug' => 'world-desk', 'sort_order' => 1]);
        $category = Category::factory()->create(['slug' => 'local-desk', 'sort_order' => 2]);
        CategoryTranslation::query()->create([
            'category_id' => $category->id, 'locale' => 'bn', 'name' => 'Localized desk',
            'slug' => 'world-desk', 'is_active' => true,
        ]);
        NavigationItem::query()->create([
            'menu_group' => 'header', 'locale' => 'bn', 'label' => 'Local desk',
            'url' => '/category/local-desk', 'sort_order' => 1, 'is_enabled' => true,
        ]);
        $this->get('/?locale=bn')->assertOk()->assertSee('href="'.self::ORIGIN.'/category/world-desk?locale=bn"', false);
        $this->get('/category/world-desk?locale=bn')->assertOk()->assertSee('Localized desk');
    }

    public function test_audit_sitemap_splits_after_one_thousand_urls_and_serializes_persisted_dates(): void
    {
        $entry = $this->article('first-batch-entry', 'en');
        $article = $entry->article;
        $article->update(['last_significant_corrected_at' => now()->subSeconds(15)]);
        $articles = array_fill(0, 1000, [
            'author_id' => $article->author_id, 'category_id' => $article->category_id,
            'status' => 'published', 'verification_status' => 'verified', 'published_at' => $article->published_at,
        ]);
        Article::query()->insert($articles);
        foreach (Article::query()->whereKeyNot($article->id)->orderBy('id')->pluck('id')->chunk(250) as $ids) {
            ArticleTranslation::query()->insert($ids->map(fn ($id) => [
                'article_id' => $id, 'locale' => 'en', 'slug' => 'shard-fixture-'.$id,
                'headline' => 'Shard fixture', 'body' => 'Test text', 'verification_status' => 'verified',
            ])->values()->all());
        }

        $index = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
        $this->assertCount(2, $index->sitemap);
        $first = simplexml_load_string($this->get('/sitemaps/en/articles/1.xml')->assertOk()->getContent());
        $second = simplexml_load_string($this->get('/sitemaps/en/articles/2.xml')->assertOk()->getContent());
        $this->assertCount(1000, $first->url);
        $this->assertCount(1, $second->url);
        $this->assertSame($article->fresh()->last_significant_corrected_at->toAtomString(), (string) $first->url[0]->lastmod);
        $this->get('/sitemaps/en/articles/3.xml')->assertNotFound();
    }

    private function article(string $slug, string $locale): ArticleTranslation
    {
        $article = Article::factory()->create([
            'status' => ArticleStatus::Published, 'verification_status' => VerificationStatus::Verified,
            'content_type' => ArticleContentType::News, 'published_at' => now()->subMinute(),
        ]);

        return ArticleTranslation::factory()->for($article)->create([
            'slug' => $slug, 'locale' => $locale, 'robots_index' => true,
            'verification_status' => VerificationStatus::Verified,
        ]);
    }
}
