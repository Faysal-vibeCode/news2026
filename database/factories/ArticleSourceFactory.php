<?php

namespace Database\Factories;

use App\Enums\VerificationStatus;
use App\Models\Article;
use App\Models\ArticleSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArticleSource>
 */
class ArticleSourceFactory extends Factory
{
    public function definition(): array
    {
        $url = 'https://example.test/source/' . fake()->unique()->uuid();

        return [
            'article_id' => Article::factory(),
            'url' => $url,
            'normalized_url_hash' => hash('sha256', $url),
            'publisher_name' => 'Synthetic Wire Fixture',
            'source_type' => 'official',
            'retrieved_at' => now()->utc(),
            'evidence_excerpt' => 'Synthetic excerpt for schema integrity verification.',
            'content_fingerprint' => hash('sha256', $url . '-body'),
            'verification_status' => VerificationStatus::Pending,
        ];
    }
}
