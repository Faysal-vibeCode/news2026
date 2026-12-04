<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Locale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CategoryTranslation>
 */
class CategoryTranslationFactory extends Factory
{
    public function definition(): array
    {
        $suffix = fake()->unique()->numerify('####');

        return [
            'category_id' => Category::factory(),
            'locale' => fn () => Locale::query()->value('code') ?? Locale::factory()->create(['code' => 'en', 'name' => 'English', 'native_name' => 'English'])->code,
            'name' => 'Synthetic Category ' . $suffix,
            'slug' => 'synthetic-category-' . $suffix,
            'description' => 'Synthetic category description.',
            'seo_title' => 'Synthetic Category SEO ' . $suffix,
            'seo_description' => 'Synthetic category SEO description.',
            'is_active' => true,
        ];
    }
}
