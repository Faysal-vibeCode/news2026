<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\VerificationStatus;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Page;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditorialLocaleAndDisclosureTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_forms_submit_the_loaded_language_and_create_forms_offer_language_selection(): void
    {
        $this->seed(FoundationReferenceSeeder::class);
        $owner = User::factory()->create();
        $owner->roles()->attach(Role::where('key', 'owner')->sole());
        $article = Article::factory()->for($owner, 'author')->create();
        $page = Page::where('route_key', 'faq')->sole();
        $this->actingAs($owner);

        foreach (['news-posts' => $article->id, 'categories' => $article->category_id, 'pages' => $page->id] as $section => $id) {
            $this->get("/admin/{$section}/{$id}/edit?locale=bn")
                ->assertOk()
                ->assertSee('type="hidden" name="locale" value="bn"', false)
                ->assertDontSee('name="locale" class="form-select', false);

            $this->get("/admin/{$section}/create")
                ->assertOk()
                ->assertSee('name="locale" class="form-select', false);
        }
    }

    public function test_published_ai_assistance_uses_a_public_disclosure_in_the_article_language(): void
    {
        $this->seed(FoundationReferenceSeeder::class);
        $article = Article::factory()->create([
            'status' => ArticleStatus::Published,
            'verification_status' => VerificationStatus::Verified,
            'published_at' => now()->subMinute(),
            'is_ai_assisted' => true,
            'ai_disclosure_label' => Article::AI_DRAFT_DISCLOSURE,
        ]);
        foreach (['en', 'bn'] as $locale) {
            ArticleTranslation::factory()->for($article)->create([
                'locale' => $locale,
                'slug' => "assisted-fixture-{$locale}",
                'verification_status' => VerificationStatus::Verified,
            ]);

            $this->get("/news/assisted-fixture-{$locale}?locale={$locale}")
                ->assertOk()
                ->assertSee(__('interface.ai_disclosure', [], $locale))
                ->assertDontSee(Article::AI_DRAFT_DISCLOSURE);
        }

        $article->update(['ai_disclosure_label' => 'Prepared with newsroom review.']);
        $this->get('/news/assisted-fixture-en?locale=en')->assertOk()->assertSee('Prepared with newsroom review.');
    }
}
