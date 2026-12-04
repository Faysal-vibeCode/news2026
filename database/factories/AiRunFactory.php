<?php

namespace Database\Factories;

use App\Models\AiProvider;
use App\Models\AiRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiRun>
 */
class AiRunFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ai_provider_id' => AiProvider::factory(),
            'article_id' => null,
            'run_key' => 'run_' . fake()->unique()->uuid(),
            'locale' => null,
            'status' => 'queued',
            'prompt_version' => 'v1',
        ];
    }
}
