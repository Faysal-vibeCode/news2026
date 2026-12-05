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
use App\Models\Media;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use SimpleXMLElement;
use Tests\TestCase;

final class NewsDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGIN = 'https://newsroom.example';

    private const NEWS_NS = 'http://www.google.com/schemas/sitemap-news/0.9';

    private Category $desk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('news_app_test', DB::connection()->getDatabaseName());
        $this->freezeSecond();
        config(['app.url' => self::ORIGIN, 'seo.publisher_name' => 'News & Culture (Fixture)']);
        Locale::factory()->create(['code' => 'en', 'is_active' => true, 'is_default' => true]);
        Locale::factory()->create(['code' => 'bn', 'is_active' => true, 'is_default' => false]);
        $this->desk = Category::factory()->create(['is_active' => true, 'slug' => 'desk']);
    }

    public function test_news_sitemap_uses_only_recent_eligible_canonical_news_and_original_dates(): void
    {
        $english = $this->story('public-news', 'en', ['published_at' => now()->subHours(48), 'last_significant_corrected_at' => now()->subHour()], [
            'headline' => "Roads & bridges\x0B",
        ]);
        $this->translate($english->article, 'খবর', 'bn', ['headline' => 'সেতুর খবর']);
        $this->story('old-corrected', 'en', ['published_at' => now()->subHours(48)->subSecond(), 'last_significant_corrected_at' => now()]);
        $this->story('future', 'en', ['published_at' => now()->addSecond()]);
        $this->story('expired', 'en', ['story_expires_at' => now()]);
        $this->story('draft', 'en', ['status' => ArticleStatus::Draft]);
        $this->story('withdrawn', 'en', ['status' => ArticleStatus::Withdrawn]);
        $this->story('future-scheduled', 'en', ['status' => ArticleStatus::Scheduled, 'scheduled_at' => now()->addHour()]);
        $this->story('unverified-article', 'en', ['verification_status' => VerificationStatus::Pending]);
        $this->story('blog', 'en', ['content_type' => ArticleContentType::Blog]);
        $this->story('unverified-translation', 'en', translation: ['verification_status' => VerificationStatus::Pending]);
        $this->story('noindex', 'en', translation: ['robots_index' => false]);
        $this->story('duplicate', 'en', translation: ['canonical_url' => self::ORIGIN.'/news/public-news']);
        Locale::factory()->create(['code' => 'es', 'is_default' => false, 'is_active' => false]);
        $this->story('inactive-locale', 'es');

        $index = $this->xml('/news-sitemap.xml');
        $this->assertSame('sitemapindex', $index->getName());
        $this->assertSame(self::ORIGIN.'/news-sitemap-1.xml', (string) $index->sitemap->loc);
        $part = $this->withSession([EnsureLocaleContext::SESSION_KEY => 'bn'])->xml('/news-sitemap-1.xml?locale=bn');
        $namespaces = $part->getDocNamespaces();
        $this->assertSame('http://www.sitemaps.org/schemas/sitemap/0.9', $namespaces['']);
        $this->assertSame(self::NEWS_NS, $namespaces['news']);
        $this->assertCount(2, $part->url);
        foreach ([['en', 'public-news', 'Roads & bridges'], ['bn', rawurlencode('খবর').'?locale=bn', 'সেতুর খবর']] as $i => [$locale, $slug, $title]) {
            $news = $part->url[$i]->children(self::NEWS_NS)->news;
            $url = self::ORIGIN.'/news/'.$slug;
            $this->assertSame($url, (string) $part->url[$i]->loc);
            $this->assertSame('News & Culture', (string) $news->publication->name);
            $this->assertSame($locale, (string) $news->publication->language);
            $this->assertSame($english->article->published_at->toAtomString(), (string) $news->publication_date);
            $this->assertSame($title, (string) $news->title);
            $this->get($url)->assertOk()->assertSee('<link rel="canonical" href="'.$url.'">', false);
        }
    }

    public function test_news_sitemap_splits_one_thousand_and_one_records_and_remains_safe_when_unconfigured(): void
    {
        $author = User::factory()->create();
        $now = now()->toDateTimeString();
        $row = ['author_id' => $author->id, 'category_id' => $this->desk->id, 'status' => 'published', 'content_type' => 'news', 'verification_status' => 'verified', 'published_at' => $now];
        Article::query()->insert(array_fill(0, 1001, $row));
        $ids = Article::where('author_id', $author->id)->orderBy('id')->pluck('id');
        $ids->chunk(250)->each(fn ($chunk) => ArticleTranslation::query()->insert($chunk->map(fn ($id) => [
            'article_id' => $id, 'locale' => 'en', 'slug' => 'batch-'.$id, 'headline' => 'Batch '.$id, 'body' => 'Fixture',
            'robots_index' => true, 'verification_status' => 'verified',
        ])->all()));

        $index = $this->xml('/news-sitemap.xml');
        $this->assertCount(2, $index->sitemap);
        $first = $this->xml('/news-sitemap-1.xml');
        $second = $this->xml('/news-sitemap-2.xml');
        $this->assertCount(1000, $first->url);
        $this->assertCount(1000, $first->xpath('//*[local-name()="news" and namespace-uri()="'.self::NEWS_NS.'"]'));
        $this->assertLessThan(50 * 1024 * 1024, strlen($first->asXML()));
        $this->assertCount(1, $second->url);
        $this->assertSame(self::ORIGIN.'/news/batch-'.$ids->last(), (string) $second->url->loc);
        $this->get('/news-sitemap-3.xml')->assertNotFound();
        $this->get('/news-sitemap-0.xml')->assertNotFound();

        config(['seo.publisher_name' => null]);
        $this->assertCount(1, $this->xml('/news-sitemap.xml')->sitemap);
        $this->assertCount(0, $this->xml('/news-sitemap-1.xml')->url);
        $this->get('/news-sitemap-2.xml')->assertNotFound();
        config(['seo.publisher_name' => str_repeat('x', 191)]);
        $this->assertCount(0, $this->xml('/news-sitemap-1.xml')->url);
    }

    public function test_article_alternates_are_reciprocal_and_independent_of_reader_session(): void
    {
        $en = $this->story('same-slug');
        $bn = $this->translate($en->article, 'same-slug', 'bn', ['headline' => 'বাংলা শিরোনাম']);
        $canonicalEn = self::ORIGIN.'/news/same-slug';
        $canonicalBn = $canonicalEn.'?locale=bn';
        $enPage = $this->withSession([EnsureLocaleContext::SESSION_KEY => 'bn'])->get($canonicalEn.'?utm_source=fixture')->assertOk();
        $bnPage = $this->withSession([EnsureLocaleContext::SESSION_KEY => 'en'])->get($canonicalBn)->assertOk();
        $enPage->assertSee('<link rel="canonical" href="'.$canonicalEn.'">', false)->assertSee('lang="en"', false);
        $bnPage->assertSee('<link rel="canonical" href="'.$canonicalBn.'">', false)->assertSee('lang="bn"', false)->assertSee('বাংলা শিরোনাম');
        foreach ([$enPage, $bnPage] as $page) {
            $page->assertSee($this->alternate('en', $canonicalEn), false)->assertSee($this->alternate('bn', $canonicalBn), false);
            $this->assertSame(2, substr_count($page->getContent(), 'hreflang='));
        }
        $this->withSession([EnsureLocaleContext::SESSION_KEY => 'bn'])->from($canonicalEn)->post('/locale', ['locale' => 'bn'])->assertRedirect($canonicalBn);
        $this->from($canonicalEn.'?locale[]=en')->post('/locale', ['locale' => 'bn'])->assertRedirect(self::ORIGIN.'/?locale=bn');
        $this->post('/locale', ['locale' => ['bn']])->assertNotFound();
        $bn->update(['robots_index' => false]);
        $this->get($canonicalEn)->assertOk()->assertDontSee('hreflang=', false);
        $this->get($canonicalBn)->assertOk()->assertDontSee('hreflang=', false);
        $bn->update(['robots_index' => true, 'verification_status' => VerificationStatus::Pending]);
        $this->get($canonicalEn)->assertOk()->assertDontSee('hreflang=', false);
        $this->get($canonicalBn)->assertNotFound();
        $target = $this->story('canonical-target');
        $bn->update(['verification_status' => VerificationStatus::Verified]);
        $en->update(['canonical_url' => self::ORIGIN.'/news/'.$target->slug]);
        $this->get($canonicalEn)->assertOk()->assertDontSee('hreflang=', false);
        $this->get($canonicalBn)->assertOk()->assertDontSee('hreflang=', false);
    }

    public function test_category_alternates_use_real_translated_slugs_and_do_not_pair_paginated_results(): void
    {
        $en = CategoryTranslation::factory()->for($this->desk)->create(['locale' => 'en', 'slug' => 'local-desk', 'is_active' => true]);
        $bn = CategoryTranslation::factory()->for($this->desk)->create(['locale' => 'bn', 'slug' => 'khobor', 'name' => 'স্থানীয় খবর', 'is_active' => true]);
        $urls = ['en' => self::ORIGIN.'/category/'.$en->slug, 'bn' => self::ORIGIN.'/category/'.$bn->slug.'?locale=bn'];
        foreach ($urls as $locale => $url) {
            $this->withSession([EnsureLocaleContext::SESSION_KEY => $locale === 'en' ? 'bn' : 'en'])->get($url)->assertOk()
                ->assertSee('<link rel="canonical" href="'.$url.'">', false)
                ->assertSee($this->alternate('en', $urls['en']), false)->assertSee($this->alternate('bn', $urls['bn']), false);
        }
        for ($i = 0; $i < 13; $i++) {
            $this->story('recent-'.$i);
        }
        $this->get($urls['en'].'?page=2')->assertOk()->assertDontSee('hreflang=', false);
        $bn->update(['is_active' => false]);
        $this->get($urls['en'])->assertOk()->assertDontSee('hreflang=', false);
        $this->get($urls['bn'])->assertNotFound();
    }

    public function test_large_image_preview_requires_opt_in_and_an_indexable_news_page_with_cleared_large_media(): void
    {
        Storage::fake('public');
        $media = Media::factory()->create(['disk' => 'public', 'storage_key' => 'discover-fixture.png', 'mime_type' => 'image/png',
            'visibility' => 'public', 'rights_status' => 'cleared', 'width' => 1200, 'height' => 675]);
        $image = imagecreatetruecolor(1200, 675);
        ob_start();
        imagepng($image);
        $bytes = ob_get_clean();
        $this->assertTrue(Storage::disk('public')->put($media->storage_key, $bytes));
        $dimensions = getimagesizefromstring(Storage::disk('public')->get($media->storage_key));
        $this->assertSame([1200, 675], array_slice($dimensions, 0, 2));
        config(['filesystems.disks.public.url' => self::ORIGIN.'/storage']);
        $story = $this->story('large-preview', article: ['featured_media_id' => $media->id]);
        $url = self::ORIGIN.'/news/'.$story->slug;
        config(['seo.discover_large_images' => true]);
        $this->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertDontSee('max-image-preview:large');
        app()['env'] = 'production';
        $this->get($url)->assertOk()->assertSee('index, follow, max-image-preview:large')->assertSee('NewsArticle');
        foreach ([['width' => 1199], ['width' => 1200, 'height' => 250], ['height' => 675, 'visibility' => 'private'], ['visibility' => 'public', 'rights_status' => 'pending']] as $changes) {
            $media->update($changes);
            $this->get($url)->assertOk()->assertDontSee('max-image-preview:large');
        }
        $media->update(['rights_status' => 'cleared']);
        $story->update(['robots_index' => false]);
        $this->get($url)->assertOk()->assertSee('noindex, follow')->assertDontSee('max-image-preview:large');
        $story->update(['robots_index' => true]);
        config(['seo.discover_large_images' => false]);
        $this->get($url)->assertOk()->assertDontSee('max-image-preview:large');
    }

    public function test_crawler_policy_and_news_advertisement_are_explicit_and_use_the_trusted_production_origin(): void
    {
        config(['seo.news_sitemap_advertise' => true, 'seo.blocked_ai_crawlers' => "GPTBot, Google-Extended, Googlebot, OAI-SearchBot\nAllow: /, GPTBot"]);
        $this->get('/robots.txt')->assertOk()->assertDontSee('GPTBot')->assertDontSee('Sitemap:');
        app()['env'] = 'production';
        $this->get(self::ORIGIN.'/robots.txt')->assertSee('Sitemap: '.self::ORIGIN.'/news-sitemap.xml')->assertDontSee('GPTBot');
        config(['seo.crawler_policy_approved' => true]);
        $response = $this->get(self::ORIGIN.'/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('Disallow: /api/')
            ->assertSee("User-agent: GPTBot\nDisallow: /", false)->assertSee("User-agent: Google-Extended\nDisallow: /", false)
            ->assertDontSee('User-agent: Googlebot')->assertDontSee('OAI-SearchBot')->assertDontSee('Allow:');
        $this->assertSame(1, substr_count($response->getContent(), 'User-agent: GPTBot'));
        $this->get('https://untrusted.example/news-sitemap.xml')->assertStatus(400);
        config(['seo.publisher_name' => null]);
        $this->get(self::ORIGIN.'/robots.txt')->assertDontSee('/news-sitemap.xml');
    }

    public function test_production_news_sitemaps_require_a_configured_https_origin(): void
    {
        $this->story('origin-check');
        config(['app.url' => 'http://newsroom.example', 'seo.news_sitemap_advertise' => true]);
        $this->get('/news-sitemap-1.xml')->assertOk()->assertSee('http://newsroom.example/news/origin-check', false);

        app()['env'] = 'production';
        $this->get('http://newsroom.example/robots.txt')->assertOk()->assertDontSee('Sitemap:');
        $this->get('http://newsroom.example/news-sitemap.xml')->assertNotFound();
        $this->get('http://newsroom.example/news-sitemap-1.xml')->assertNotFound();
    }

    public function test_effective_default_locale_keeps_alternates_and_news_canonicals_aligned(): void
    {
        Locale::where('code', 'en')->update(['is_default' => false, 'sort_order' => 1]);
        Locale::where('code', 'bn')->update(['sort_order' => 2]);
        $en = $this->story('default-english');
        $this->translate($en->article, 'alternate-bengali', 'bn');
        $enUrl = self::ORIGIN.'/news/default-english';
        $bnUrl = self::ORIGIN.'/news/alternate-bengali?locale=bn';

        $this->withSession([EnsureLocaleContext::SESSION_KEY => 'bn'])->get($enUrl)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$enUrl.'">', false)
            ->assertSee($this->alternate('en', $enUrl), false)->assertSee($this->alternate('bn', $bnUrl), false);
        $this->get($bnUrl)->assertOk()->assertSee($this->alternate('en', $enUrl), false)
            ->assertSee($this->alternate('bn', $bnUrl), false);
        $part = $this->xml('/news-sitemap-1.xml');
        $this->assertSame($enUrl, (string) $part->url[0]->loc);
        $this->assertSame($bnUrl, (string) $part->url[1]->loc);
    }

    public function test_news_sitemaps_and_alternates_exclude_unroutable_legacy_slugs(): void
    {
        $en = $this->story('valid-story');
        $this->translate($en->article, 'nested/path', 'bn');
        $this->get('/news/nested/path?locale=bn')->assertNotFound();
        $this->get('/news/valid-story')->assertOk()->assertDontSee('hreflang=', false);
        $part = $this->xml('/news-sitemap-1.xml');
        $this->assertCount(1, $part->url);
        $this->assertSame(self::ORIGIN.'/news/valid-story', (string) $part->url->loc);

        $this->from(self::ORIGIN.'/news/valid-story')->post('/locale', ['locale' => 'bn'])
            ->assertRedirect(self::ORIGIN.'/?locale=bn');
        $this->story('related-bengali', 'bn');
        $this->get('/news/related-bengali?locale=bn')->assertOk()->assertDontSee('/news/nested/path', false);

        CategoryTranslation::factory()->for($this->desk)->create(['locale' => 'en', 'slug' => 'valid-desk', 'is_active' => true]);
        CategoryTranslation::factory()->for($this->desk)->create(['locale' => 'bn', 'slug' => 'nested/category', 'is_active' => true]);
        $this->get('/category/nested/category?locale=bn')->assertNotFound();
        $this->get('/category/valid-desk')->assertOk()->assertDontSee('hreflang=', false);
        $this->from(self::ORIGIN.'/category/valid-desk')->post('/locale', ['locale' => 'bn'])
            ->assertRedirect(self::ORIGIN.'/?locale=bn');
    }

    public function test_blog_detail_and_other_public_route_types_follow_the_approved_language_scope(): void
    {
        $blog = $this->story('english-blog', article: ['content_type' => ArticleContentType::Blog]);
        $this->translate($blog->article, 'bengali-blog', 'bn');
        $en = self::ORIGIN.'/blog/english-blog';
        $bn = self::ORIGIN.'/blog/bengali-blog?locale=bn';
        foreach ([$en, $bn] as $url) {
            $this->get($url)->assertOk()->assertSee('BlogPosting')
                ->assertSee($this->alternate('en', $en), false)->assertSee($this->alternate('bn', $bn), false)
                ->assertDontSee('hreflang="x-default"', false);
        }
        foreach (['/', '/stories', '/latest-news', '/all-news', '/blog', '/search?q=Synthetic', '/advertising-preferences'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('hreflang=', false);
        }
        foreach (['about', 'contact', 'editorial-policy', 'corrections', 'privacy-policy', 'terms', 'faq', 'page.extra-policy'] as $routeKey) {
            $page = Page::factory()->create(['route_key' => $routeKey, 'status' => PageStatus::Published]);
            $slug = str($routeKey)->afterLast('.')->toString();
            PageTranslation::factory()->for($page)->create(['locale' => 'en', 'title' => 'Synthetic transparency fixture',
                'slug' => $slug, 'body_sanitized' => '<p>Synthetic policy body.</p>']);
            $this->get($routeKey === 'page.extra-policy' ? '/pages/'.$slug : '/'.$slug)->assertOk()
                ->assertSee('Synthetic transparency fixture')->assertDontSee('hreflang=', false);
        }
    }

    private function xml(string $uri): SimpleXMLElement
    {
        $response = $this->get($uri)->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $xml = simplexml_load_string($response->getContent());
        $this->assertInstanceOf(SimpleXMLElement::class, $xml);

        return $xml;
    }

    private function story(string $slug, string $locale = 'en', array $article = [], array $translation = []): ArticleTranslation
    {
        $story = Article::factory()->for($this->desk)->create($article + [
            'status' => ArticleStatus::Published, 'verification_status' => VerificationStatus::Verified,
            'content_type' => ArticleContentType::News, 'published_at' => now()->subHour(),
        ]);

        return $this->translate($story, $slug, $locale, $translation);
    }

    private function translate(Article $article, string $slug, string $locale, array $translation = []): ArticleTranslation
    {
        return ArticleTranslation::factory()->for($article)->create($translation + [
            'locale' => $locale, 'slug' => $slug, 'robots_index' => true, 'verification_status' => VerificationStatus::Verified,
        ]);
    }

    private function alternate(string $locale, string $url): string
    {
        return '<link rel="alternate" hreflang="'.$locale.'" href="'.$url.'">';
    }
}
