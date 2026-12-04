<?php

namespace Database\Factories;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'route_key' => 'test.page.' . fake()->unique()->numerify('####'),
            'template_key' => 'static_page',
            'page_group' => 'public',
            'status' => PageStatus::Draft,
            'is_system_mandatory' => false,
        ];
    }
}
