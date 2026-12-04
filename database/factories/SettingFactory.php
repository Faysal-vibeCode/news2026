<?php

namespace Database\Factories;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Setting>
 */
class SettingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'key' => 'test.setting.' . fake()->unique()->numerify('####'),
            'group' => 'general',
            'locale' => null,
            'scope_key' => 'global',
            'value_type' => 'string',
            'value' => 'synthetic_value',
            'is_public' => false,
            'is_sensitive' => false,
        ];
    }
}
