<?php

namespace Database\Factories;

use App\Models\Locale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Locale>
 */
class LocaleFactory extends Factory
{
    public function definition(): array
    {
        $code = fake()->unique()->lexify('??') . '-' . fake()->lexify('??');

        return [
            'code' => strtolower($code),
            'name' => 'Synthetic Locale ' . strtoupper($code),
            'native_name' => 'Synthetic ' . strtoupper($code),
            'script' => 'Latn',
            'direction' => 'ltr',
            'is_default' => false,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(10, 999),
        ];
    }
}
