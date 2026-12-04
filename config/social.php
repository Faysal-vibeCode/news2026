<?php

return [
    'live_requests_enabled' => env('SOCIAL_LIVE_REQUESTS_ENABLED', false),
    'allow_test_transport' => false,
    'authorized_providers' => array_values(array_filter(explode(',', (string) env('SOCIAL_AUTHORIZED_PROVIDERS', '')))),
    'origin' => env('SOCIAL_PUBLIC_ORIGIN'),
    'media_origin' => env('SOCIAL_PUBLIC_MEDIA_ORIGIN'),
    'queue_connection' => env('SOCIAL_QUEUE_CONNECTION', 'social_database'),
    'facebook' => [
        'client_id' => env('SOCIAL_FACEBOOK_APP_ID'),
        'client_secret' => env('SOCIAL_FACEBOOK_APP_SECRET'),
        'version' => env('SOCIAL_FACEBOOK_GRAPH_VERSION', 'v27.0'),
    ],
    'x' => [
        'media_enabled' => env('SOCIAL_X_MEDIA_ENABLED', false),
        'client_id' => env('SOCIAL_X_CLIENT_ID'),
        'client_secret' => env('SOCIAL_X_CLIENT_SECRET'),
    ],
    'instagram' => [
        'client_id' => env('SOCIAL_INSTAGRAM_APP_ID'),
        'client_secret' => env('SOCIAL_INSTAGRAM_APP_SECRET'),
        'version' => env('SOCIAL_INSTAGRAM_GRAPH_VERSION', 'v27.0'),
    ],
    'threads' => [
        'client_id' => env('SOCIAL_THREADS_APP_ID'),
        'client_secret' => env('SOCIAL_THREADS_APP_SECRET'),
    ],
    'linkedin' => [
        'client_id' => env('SOCIAL_LINKEDIN_CLIENT_ID'),
        'client_secret' => env('SOCIAL_LINKEDIN_CLIENT_SECRET'),
        'version' => env('SOCIAL_LINKEDIN_API_VERSION', '202608'),
    ],
    'pinterest' => [
        'client_id' => env('SOCIAL_PINTEREST_APP_ID'),
        'client_secret' => env('SOCIAL_PINTEREST_APP_SECRET'),
    ],
];
