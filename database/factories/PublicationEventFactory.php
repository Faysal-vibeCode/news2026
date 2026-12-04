<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\PublicationEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PublicationEvent>
 */
class PublicationEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'article_id' => Article::factory(),
            'revision_id' => fn (array $attrs) => ArticleRevision::factory()->create(['article_id' => $attrs['article_id']])->id,
            'event_key' => 'pub_' . fake()->unique()->uuid(),
            'event_type' => 'publish',
            'state' => 'pending',
            'correlation_id' => (string) Str::uuid(),
        ];
    }
}
