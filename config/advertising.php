<?php

return [
    'direct_serving' => env('ADS_DIRECT_SERVING_ENABLED', false),
    'seller_publication' => env('ADS_SELLER_PUBLICATION_ENABLED', false),
    'site_verification' => env('ADS_SITE_VERIFICATION_ENABLED', false),
    'isolated' => env('ADS_ISOLATED_FIXTURES', false),
    'schedule_timezone' => 'Asia/Dhaka',
    'adsense_serving' => env('ADSENSE_SERVING_ENABLED', false),
    'adsense_publisher' => env('ADSENSE_APPROVED_PUBLISHER'),
    'adsense_origin' => env('ADSENSE_APPROVED_ORIGIN'),
    'adsense_placements' => array_filter(explode(',', (string) env('ADSENSE_VERIFIED_PLACEMENTS', ''))),
    'adsense_csp_reviewed' => env('ADSENSE_CSP_REVIEWED', false),
    'adsense_resource_origins' => [
        'frame' => array_filter(explode(',', (string) env('ADSENSE_CSP_FRAME_ORIGINS', ''))),
        'img' => array_filter(explode(',', (string) env('ADSENSE_CSP_IMAGE_ORIGINS', ''))),
        'connect' => array_filter(explode(',', (string) env('ADSENSE_CSP_CONNECT_ORIGINS', ''))),
    ],
    'reporting' => [
        'enabled' => env('ADSENSE_REPORTING_ENABLED', false),
        'client_id' => env('ADSENSE_REPORTING_CLIENT_ID'),
        'client_secret' => env('ADSENSE_REPORTING_CLIENT_SECRET'),
        'redirect_uri' => env('ADSENSE_REPORTING_REDIRECT_URI'),
        'pkce' => env('ADSENSE_REPORTING_PKCE', true),
    ],
];
