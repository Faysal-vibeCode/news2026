<?php

return [
    'publisher_name' => env('SEO_PUBLISHER_NAME'),
    'news_sitemap_advertise' => env('SEO_NEWS_SITEMAP_ADVERTISE', false),
    'discover_large_images' => env('SEO_DISCOVER_LARGE_IMAGES', false),
    'crawler_policy_approved' => env('SEO_CRAWLER_POLICY_APPROVED', false),
    'blocked_ai_crawlers' => env('SEO_BLOCKED_AI_CRAWLERS', ''),
];
