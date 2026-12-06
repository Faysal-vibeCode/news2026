<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Resolves navigation records to named public routes or safe URLs.
 */
final class PublicNavigation
{
    /**
     * @var array<string, string>
     */
    private const ROUTE_MAP = [
        'home' => 'home',
        'categories' => 'categories.index',
        'stories' => 'stories.index',
        'latest-news' => 'latest-news.index',
        'all-news' => 'all-news.index',
        'search' => 'search.index',
        'blog.index' => 'blog.index',
        'rss' => 'seo.feed',
        'faq' => 'pages.faq',
        'about' => 'pages.about',
        'contact' => 'pages.contact',
        'editorial-policy' => 'pages.editorial-policy',
        'corrections' => 'pages.corrections',
        'privacy-policy' => 'pages.privacy-policy',
        'terms' => 'pages.terms',
    ];

    /**
     * Page routes that stay unpublished until the page record itself is published.
     *
     * @var list<string>
     */
    public const PAGE_ROUTE_KEYS = [
        'faq',
        'about',
        'contact',
        'editorial-policy',
        'corrections',
        'privacy-policy',
        'terms',
    ];

    /**
     * @return list<string>
     */
    public static function routeKeys(): array
    {
        return array_keys(self::ROUTE_MAP);
    }

    public static function hasRouteKey(string $routeKey): bool
    {
        return isset(self::ROUTE_MAP[$routeKey]);
    }

    public static function routeName(string $routeKey): ?string
    {
        return self::ROUTE_MAP[$routeKey] ?? null;
    }

    public static function isCustomPage(string $routeKey): bool
    {
        return str_starts_with($routeKey, 'page.');
    }

    public static function requiresPublishedPage(string $routeKey): bool
    {
        return in_array($routeKey, self::PAGE_ROUTE_KEYS, true) || self::isCustomPage($routeKey);
    }

    /**
     * @return array<string, string>
     */
    public static function routeOptions(): array
    {
        return [
            'home' => 'Home',
            'categories' => 'Categories',
            'stories' => 'Stories',
            'latest-news' => 'Latest News',
            'all-news' => 'All News',
            'search' => 'Search',
            'blog.index' => 'Blog',
            'rss' => 'RSS Feed',
            'faq' => 'FAQ',
            'about' => 'About',
            'contact' => 'Contact',
            'editorial-policy' => 'Editorial Policy',
            'corrections' => 'Corrections',
            'privacy-policy' => 'Privacy Policy',
            'terms' => 'Terms of Use',
        ];
    }

    public static function resolveHref(?string $routeKey, ?string $url, ?string $pageSlug = null): ?string
    {
        if ($routeKey !== null && self::isCustomPage($routeKey)) {
            return $pageSlug === null ? null : PublicUrl::route('pages.custom', ['slug' => $pageSlug]);
        }

        if (is_string($routeKey) && isset(self::ROUTE_MAP[$routeKey]) && Route::has(self::ROUTE_MAP[$routeKey])) {
            return PublicUrl::route(self::ROUTE_MAP[$routeKey]);
        }
        if (is_string($url) && preg_match('~\A/category/([^/?#]+)\z~', $url, $path)) {
            return PublicUrl::route('category.show', ['slug' => rawurldecode($path[1])]);
        }

        return InputSanitizer::normalizeSafeUrl($url, true, false);
    }

    public static function isCurrent(string $href): bool
    {
        $path = parse_url($href, PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';
        $current = '/'.ltrim(request()->path(), '/');

        if ($path === '/') {
            return $current === '/';
        }

        return rtrim($path, '/') === rtrim($current, '/');
    }
}
