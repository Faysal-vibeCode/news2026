<?php

namespace Database\Factories;

use App\Models\Locale;
use App\Models\Page;
use App\Models\PageTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageTranslation>
 */
class PageTranslationFactory extends Factory
{
    public function definition(): array
    {
        $suffix = fake()->unique()->numerify('####');

        return [
            'page_id' => Page::factory(),
            'locale' => fn () => Locale::query()->value('code') ?? Locale::factory()->create(['code' => 'en', 'name' => 'English', 'native_name' => 'English'])->code,
            'title' => 'Synthetic Page ' . $suffix,
            'slug' => 'synthetic-page-' . $suffix,
            'body_sanitized' => '<p>Synthetic test page content.</p>',
            'robots_directive' => 'noindex,nofollow',
        ];
    }
}
