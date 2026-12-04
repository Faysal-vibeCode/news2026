<?php

namespace Database\Factories;

use App\Models\AdConfiguration;
use App\Models\AdPlacement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdConfiguration>
 */
class AdConfigurationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ad_placement_id' => AdPlacement::factory(),
            'provider_key' => 'sandbox_ads',
            'slot_identifier' => 'slot-' . fake()->numerify('####'),
            'safe_config_json' => ['width' => 728, 'height' => 90],
            'device_visibility' => 'all',
            'frequency_cap_minutes' => null,
            'is_active' => false,
        ];
    }
}
