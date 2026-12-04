<?php

namespace Database\Factories;

use App\Models\AiProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiProvider>
 */
class AiProviderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'provider_key' => 'sandbox_ai_' . fake()->unique()->numerify('###'),
            'display_name' => 'Synthetic AI Adapter',
            'model_identifier' => 'sandbox-model-v1',
            'encrypted_credentials' => ['api_key' => 'synthetic-ai-secret'],
            'is_active' => false,
            'daily_quota_limit' => 10,
            'timeout_seconds' => 30,
        ];
    }
}
