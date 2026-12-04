<?php

namespace Database\Factories;

use App\Enums\SocialDeliveryStatus;
use App\Models\PublicationEvent;
use App\Models\SocialAccount;
use App\Models\SocialDelivery;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialDelivery>
 */
class SocialDeliveryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'publication_event_id' => PublicationEvent::factory(),
            'social_account_id' => SocialAccount::factory(),
            'status' => SocialDeliveryStatus::Pending,
            'payload_hash' => hash('sha256', fake()->unique()->uuid()),
            'attempt_count' => 0,
        ];
    }
}
