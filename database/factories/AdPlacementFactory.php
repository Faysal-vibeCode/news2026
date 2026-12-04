<?php

namespace Database\Factories;

use App\Enums\AdPlacementType;
use App\Models\AdPlacement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdPlacement>
 */
class AdPlacementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'placement_key' => 'test_slot_' . fake()->unique()->numerify('####'),
            'placement_type' => AdPlacementType::Banner,
            'description' => 'Synthetic ad placement fixture',
            'is_active' => false,
        ];
    }
}
