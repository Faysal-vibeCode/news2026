<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Test Category ' . fake()->unique()->numerify('###');

        return [
            'slug' => Str::slug($name),
            'default_name' => $name,
            'sort_order' => fake()->numberBetween(1, 100),
            'is_active' => true,
            'display_settings' => ['layout' => 'standard'],
        ];
    }
}
