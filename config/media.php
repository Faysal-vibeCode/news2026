<?php

return [
    'private_disk' => 'r2',
    'public_disk' => 'r2_public',
    'max_upload_kb' => 2048,
    'max_pixels' => 8000000,
    'max_dimension' => 8000,
    'processing_memory_mb' => 160,
    'widths' => [160, 320, 640, 960, 1280],
    'jpeg_quality' => 85,
    'webp_quality' => 82,
    'avif_quality' => 60,
    'allow_local_test_storage' => false,
    'private_bucket_confirmed' => env('R2_PRIVATE_BUCKET_CONFIRMED', false),
    'verification_enabled' => env('R2_VERIFICATION_ENABLED', false),
];
