<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\VerificationStatus;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Locale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase19AccessibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_bypass_and_article_error_use_the_requested_language(): void
    {
        Locale::factory()->create(['code' => 'en', 'is_default' => true]);
        Locale::factory()->create(['code' => 'bn', 'native_name' => 'বাংলা', 'is_default' => false]);

        $this->get('/?locale=bn')->assertOk()
            ->assertSee('<html lang="bn"', false)
            ->assertSee('href="#main">মূল বিষয়বস্তুতে যান', false)
            ->assertSee('<main id="main" tabindex="-1">', false)
            ->assertSee('type="submit" lang="en"', false);

        $this->get('/news/missing-accessibility-fixture?locale=bn')->assertNotFound()
            ->assertSee('<html lang="bn"', false)
            ->assertSee('<h1>পাতা পাওয়া যায়নি</h1>', false);
    }

    public function test_search_thumbnail_placeholder_adds_no_empty_link(): void
    {
        Locale::factory()->create(['code' => 'en', 'is_default' => true]);
        $article = Article::factory()->create([
            'status' => ArticleStatus::Published,
            'verification_status' => VerificationStatus::Verified,
            'published_at' => now()->subMinute(),
            'featured_media_id' => null,
        ]);
        ArticleTranslation::factory()->for($article)->create([
            'locale' => 'en',
            'headline' => 'An accessible test headline',
            'slug' => 'accessible-headline',
            'verification_status' => VerificationStatus::Verified,
        ]);

        $this->get('/search?q=accessible')->assertOk()
            ->assertSee('An accessible test headline')
            ->assertSee('<span class="news-card-media" aria-hidden="true">', false)
            ->assertDontSee('<a class="news-card-media"', false);
    }
}
