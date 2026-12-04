<?php

namespace Database\Factories;

use App\Models\SocialAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialAccount>
 */
class SocialAccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'platform' => 'facebook',
            'account_name' => 'Synthetic Page ' . fake()->numerify('###'),
            'remote_account_key' => 'page_' . fake()->unique()->numerify('######'),
            'encrypted_credentials' => ['token' => 'synthetic-test-token'],
            'permissions_json' => ['pages_manage_posts'],
            'permission_state' => 'pending',
            'is_active' => false,
        ];
    }
}
