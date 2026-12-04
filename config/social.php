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
        'client_id' => env('SOCIAL_X_CLIENT_ID'),
        'client_secret' => env('SOCIAL_X_CLIENT_SECRET'),
    ],
];
