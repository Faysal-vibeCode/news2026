<?php

namespace Database\Factories;

use App\Enums\MediaRightsStatus;
use App\Enums\MediaVisibility;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    public function definition(): array
    {
        $key = 'tests/' . fake()->unique()->uuid() . '.webp';

        return [
            'disk' => 'local',
            'storage_key' => $key,
            'original_filename' => 'fixture.webp',
            'mime_type' => 'image/webp',
            'byte_size' => 10240,
            'width' => 1200,
            'height' => 630,
            'checksum_sha256' => hash('sha256', $key),
            'visibility' => MediaVisibility::Private,
            'alt_text' => 'Synthetic test image placeholder',
            'rights_status' => MediaRightsStatus::Pending,
            'uploaded_by' => User::factory(),
        ];
    }
}
