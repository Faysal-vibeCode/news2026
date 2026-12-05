<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\VerificationStatus;
use App\Models\Article;
use App\Models\ArticleSource;
use App\Models\ArticleTranslation;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Locale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class AdvancedSearchOptimizationTest extends TestCase
{
    use RefreshDatabase;

    private Category $desk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('news_app_test', DB::connection()->getDatabaseName());
        config(['app.url' => 'https://desk.example.test', 'seo.publisher_name' => 'Fixture News Publisher']);
        Locale::factory()->create(['code' => 'en', 'is_default' => true, 'is_active' => true]);
        Locale::factory()->create(['code' => 'bn', 'is_default' => false, 'is_active' => true]);
        $this->desk = Category::factory()->create(['is_active' => true]);
    }

    public function test_ranked_localized_search_corpus(): void
    {
        $topic = Category::factory()->create(['is_active' => true]);
        CategoryTranslation::factory()->for($topic)->create(['locale' => 'en', 'name' => 'Bridge renewal', 'is_active' => true]);
        CategoryTranslation::factory()->for($topic)->create(['locale' => 'bn', 'name' => 'সেতু সংস্কার', 'is_active' => true]);
        $exact = $this->publish('bridge', 'Bridge renewal', '', age: 40);
        $this->publish('timeline', 'Bridge renewal timeline', '', age: 25);
        $this->publish('report', 'Council reviews bridge renewal', '', age: 15);
        $this->publish('budget', 'Council budget', 'Committee considered bridge renewal.', age: 5);
        $this->publish('engineering', 'Engineering hearing', '', category: $topic);
        ArticleTranslation::factory()->for($exact)->create([
            'locale' => 'bn', 'slug' => 'setu', 'headline' => 'সেতু সংস্কার', 'summary' => 'স্থানীয় সেতু নিয়ে প্রতিবেদন।',
            'verification_status' => VerificationStatus::Verified,
        ]);
        $this->publish('draft', 'Pending notice bridge renewal', 'Pending notice')->update(['status' => ArticleStatus::Draft]);
        $this->publish('withdrawn', 'Withdrawn update bridge renewal', 'Withdrawn update')->update(['status' => ArticleStatus::Withdrawn]);
        $this->publish('scheduled', 'Future update bridge renewal', 'Future update')->update(['published_at' => now()->addHour()]);
        $this->publish('expired', 'Expired update bridge renewal', 'Expired update')->update(['story_expires_at' => now()->subHour()]);
        $this->publish('pending', 'Unverified headline bridge renewal', 'Unverified headline')->translations()->update(['verification_status' => 'pending']);
        $this->publish('literal', '100% open', '');

        $ranked = ['Bridge renewal', 'Bridge renewal timeline', 'Council reviews bridge renewal', 'Council budget', 'Engineering hearing'];
        $cases = [
            ['Bridge renewal', 'en', 200, $ranked],
            ['Bridge   renewal', 'en', 200, $ranked],
            ['renewal timeline', 'en', 200, ['Bridge renewal timeline']],
            ['committee considered', 'en', 200, ['Council budget']],
            ['renewal', 'en', 200, ['Council reviews bridge renewal', 'Bridge renewal timeline', 'Bridge renewal', 'Council budget', 'Engineering hearing']],
            ['hearing', 'en', 200, ['Engineering hearing']],
            ['সেতু', 'bn', 200, ['সেতু সংস্কার']],
            ['সেতু', 'en', 200, []],
            ['Pending notice', 'en', 200, []],
            ['Withdrawn update', 'en', 200, []],
            ['Future update', 'en', 200, []],
            ['Expired update', 'en', 200, []],
            ['Unverified headline', 'en', 200, []],
            ['absent topic', 'en', 200, []],
            ['100%', 'en', 200, ['100% open']],
            [str_repeat('x', 121), 'en', 422, []],
            [['bridge'], 'en', 422, []],
        ];
        $results = [];
        foreach ($cases as [$query, $locale, $status, $expected]) {
            $started = hrtime(true);
            $response = $this->get('/search?'.http_build_query(['q' => $query, 'locale' => $locale]))->assertStatus($status);
            $actual = array_column($response->viewData('cards'), 'headline');
            $results[] = [
                'query' => $query, 'locale' => $locale, 'expected' => $expected, 'actual' => $actual,
                'incorrect' => array_values(array_diff($actual, $expected)), 'missing' => array_values(array_diff($expected, $actual)),
                'status' => $response->getStatusCode(), 'kernel_ms' => round((hrtime(true) - $started) / 1e6, 1),
            ];
            $this->assertSame($expected, $actual);
        }
        if (getenv('PHASE16_QA_EVIDENCE') === '1') {
            file_put_contents(storage_path('app/phase16/relevance.json'), json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        }
        $this->get('/search?q=Bridge%20renewal&page=2')->assertNotFound();
    }

    public function test_search_paginates_with_the_normalized_query_and_explicit_locale(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            $article = $this->publish('article-'.$i, 'Fixture headline '.$i, '', age: $i);
            ArticleTranslation::factory()->for($article)->create([
                'locale' => 'bn', 'slug' => 'shongbad-'.$i, 'headline' => 'সেতু '.$i,
                'verification_status' => VerificationStatus::Verified,
            ]);
        }
        $this->withSession(['public_locale' => 'bn'])->get('/search?q=%20'.rawurlencode('সেতু').'%20&utm_source=irrelevant')
            ->assertOk()->assertSee('locale=bn&amp;q='.urlencode('সেতু').'&amp;page=2', false)->assertDontSee('utm_source');
        $second = $this->get('/search?locale=bn&q='.rawurlencode('সেতু').'&page=2')->assertOk();
        $this->assertSame(['সেতু 13'], array_column($second->viewData('cards'), 'headline'));
    }

    public function test_reader_and_crawler_receive_identical_attributable_article_content(): void
    {
        $article = $this->publish('verified-brief', 'Verified fixture brief', 'Public introductory summary.');
        $article->update(['is_ai_assisted' => true, 'last_significant_corrected_at' => now()->subSeconds(5), 'correction_reason' => 'Fixture correction.']);
        foreach ([
            ['https://municipal.example.test/record', 'Approved fixture source', VerificationStatus::Verified],
            ['https://news.example.test/pending', 'Pending source', VerificationStatus::Pending],
            ['https://news.example.test/record?access_token=private-marker', 'Credential-bearing source', VerificationStatus::Verified],
            ['https://desk.example.test/admin/evidence', 'Private route source', VerificationStatus::Verified],
        ] as [$url, $publisher, $status]) {
            ArticleSource::factory()->for($article)->create([
                'url' => $url, 'publisher_name' => $publisher, 'verification_status' => $status,
                'evidence_excerpt' => 'PRIVATE EVIDENCE MARKER',
            ]);
        }

        $normal = $this->get('/news/verified-brief')->assertOk();
        $crawler = $this->get('/news/verified-brief', ['User-Agent' => 'OAI-SearchBot'])->assertOk();
        $body = fn ($response) => substr($response->getContent(), strpos($response->getContent(), '<article '), strpos($response->getContent(), '</article>') - strpos($response->getContent(), '<article '));
        $this->assertSame($body($normal), $body($crawler));
        $normal->assertSee('Approved fixture source')->assertSee('Public introductory summary.')
            ->assertSee('This article was prepared with AI assistance.')->assertSee('Fixture correction.')
            ->assertDontSee('Pending source')->assertDontSee('Private route source')
            ->assertDontSee('Credential-bearing source')->assertDontSee('private-marker')->assertDontSee('PRIVATE EVIDENCE MARKER');
        preg_match('~<script type="application/ld\+json"[^>]*>(.*?)</script>~s', $normal->getContent(), $match);
        $schema = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('en', $schema['inLanguage']);
        $this->assertSame($schema['url'], $schema['mainEntityOfPage']);
        $this->assertSame([['@type' => 'CreativeWork', 'url' => 'https://municipal.example.test/record', 'name' => 'Approved fixture source']], $schema['citation']);
        $this->assertSame('Fixture News Publisher', $schema['publisher']['name']);
        $this->assertSame($article->author->name, $schema['author']['name']);
        $this->assertArrayNotHasKey('reviewedBy', $schema);
        $this->get('/robots.txt')->assertSee('Disallow: /admin')->assertDontSee('GPTBot')->assertDontSee('Sitemap:');
    }

    private function publish(string $slug, string $headline, string $summary, int $age = 10, ?Category $category = null): Article
    {
        $article = Article::factory()->for($category ?? $this->desk)->create([
            'status' => ArticleStatus::Published, 'verification_status' => VerificationStatus::Verified,
            'published_at' => now()->subMinutes($age),
        ]);
        ArticleTranslation::factory()->for($article)->create([
            'locale' => 'en', 'slug' => $slug, 'headline' => $headline, 'summary' => $summary,
            'body' => '<p>Fixture article with an accessible lead paragraph.</p>',
            'verification_status' => VerificationStatus::Verified,
        ]);

        return $article;
    }
}
