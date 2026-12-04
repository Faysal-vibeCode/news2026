<?php

namespace Database\Factories;

use App\Enums\VerificationStatus;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Locale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArticleTranslation>
 */
class ArticleTranslationFactory extends Factory
{
    public function definition(): array
    {
        $suffix = fake()->unique()->numerify('######');

        return [
            'article_id' => Article::factory(),
            'locale' => fn () => Locale::query()->value('code') ?? Locale::factory()->create(['code' => 'en', 'name' => 'English', 'native_name' => 'English'])->code,
            'slug' => 'synthetic-article-' . $suffix,
            'headline' => '[SYNTHETIC FIXTURE] Article ' . $suffix,
            'summary' => 'Synthetic summary text for test fixture ' . $suffix,
            'body' => 'Synthetic body content for Phase 02 database verification.',
            'robots_index' => false,
            'verification_status' => VerificationStatus::Pending,
        ];
    }
}
