<?php

namespace App\Support;

/**
 * Central registry of reserved system paths that editable page slugs must never override.
 */
final class ReservedRoutes
{
    /**
     * @var list<string>
     */
    public const RESERVED_SEGMENTS = [
        'admin',
        'api',
        'up',
        'storage',
        'assets',
        'search',
        'login',
        'logout',
        'register',
        'password',
        'rss',
        'sitemap.xml',
        'news-sitemap.xml',
        'robots.txt',
        'ads.txt',
        'news',
        'blog',
        'category',
        'categories',
        'stories',
        'latest-news',
        'all-news',
        'locale',
        'pages',
    ];

    public static function isReserved(string $slug): bool
    {
        $normalized = strtolower(trim($slug, "/ \t\n\r\0\x0B"));
        if ($normalized === '') {
            return true;
        }

        $firstSegment = explode('/', $normalized)[0];

        return in_array($firstSegment, self::RESERVED_SEGMENTS, true);
    }
}
