<?php

namespace App\Support;

use App\Enums\ArticleContentType;
use App\Services\PublicContentResolverService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class PublicUrl
{
    public static function origin(): ?string
    {
        $url = (string) config('app.url');
        $parts = parse_url($url);

        return is_array($parts)
            && in_array($parts['path'] ?? '', ['', '/'], true)
            && ! array_key_exists('query', $parts) && ! array_key_exists('fragment', $parts)
            ? self::base($url)
            : null;
    }

    public static function route(string $name, array $parameters = [], ?string $locale = null, ?string $default = null): string
    {
        $path = route($name, $parameters, false);
        $locale ??= app()->getLocale();
        $resolved = request()->attributes->get('resolved_locale', []);
        $default ??= isset($resolved['code'])
            ? ($resolved['is_default'] ? $resolved['code'] : '')
            : (string) config('app.locale');

        return self::path($path, $locale, $default);
    }

    public static function path(string $path, string $locale, string $default): string
    {
        return (self::origin() ?? '').$path.($locale !== $default
            ? (str_contains($path, '?') ? '&' : '?').'locale='.rawurlencode($locale)
            : '');
    }

    public static function article(ArticleContentType $type, string $slug, ?string $locale = null, ?string $default = null): string
    {
        return self::route($type->value.'.show', ['slug' => $slug], $locale, $default);
    }

    public static function canonical(string $fallback, ?string $override, ?string $locale = null): string
    {
        if (! self::validOverride($override)) {
            return $fallback;
        }

        $path = parse_url($override, PHP_URL_PATH) ?: '/';
        $query = parse_url($fallback, PHP_URL_QUERY);
        if ($path !== parse_url($fallback, PHP_URL_PATH) && ! self::isPublicCanonical($path, $locale ?? app()->getLocale())) {
            return $fallback;
        }

        return self::origin().$path.($query ? '?'.$query : '');
    }

    public static function validOverride(?string $url): bool
    {
        if ($url === null || ! self::sameOrigin($url)) {
            return false;
        }

        $parts = parse_url($url);

        return ! array_key_exists('query', $parts) && ! array_key_exists('fragment', $parts)
            && self::safePath($parts['path'] ?? '/');
    }

    public static function sameOrigin(string $url): bool
    {
        $origin = self::origin();

        return $origin !== null && self::base($url) === $origin;
    }

    private static function isPublicCanonical(string $path, string $locale): bool
    {
        $content = app(PublicContentResolverService::class);
        if (preg_match('~\A/(news|blog)/([^/]+)\z~', $path, $matches)) {
            $article = $content->findPublishedArticleBySlug($locale, rawurldecode($matches[2]), ArticleContentType::from($matches[1]));
            $translation = $article?->translations->first();

            return $translation?->robots_index === true && self::pointsToItself($translation->canonical_url, $path);
        }
        if (preg_match('~\A/category/([^/]+)\z~', $path, $matches)) {
            $slug = rawurldecode($matches[1]);

            return $content->findActiveCategoryBySlug($locale, $slug)?->translations->first()?->slug === $slug;
        }
        if (preg_match('~\A/pages/([^/]+)\z~', $path, $matches)) {
            $key = $content->findPublishedCustomPageBySlug($locale, rawurldecode($matches[1]));

            return $key !== null && self::indexablePage($content, $key, $locale, $path);
        }
        foreach (array_diff(PublicNavigation::routeKeys(), ['search', 'rss']) as $key) {
            if (route(PublicNavigation::routeName($key), [], false) === $path) {
                return self::indexablePage($content, $key, $locale, $path);
            }
        }

        return false;
    }

    private static function indexablePage(PublicContentResolverService $content, string $key, string $locale, string $path): bool
    {
        $translation = $content->findPublishedPageByRouteKey($key, $locale)?->translations->first();

        return $translation !== null && ! str_contains(strtolower((string) $translation->robots_directive), 'noindex')
            && self::pointsToItself($translation->canonical_url, $path);
    }

    private static function pointsToItself(?string $override, string $path): bool
    {
        return ! self::validOverride($override) || (parse_url($override, PHP_URL_PATH) ?: '/') === $path;
    }

    public static function image(?string $url): ?string
    {
        if ($url !== null && self::safePath($url)) {
            return self::origin() !== null ? self::origin().$url : null;
        }

        return $url !== null && self::base($url) !== null ? $url : null;
    }

    public static function safePath(string $path): bool
    {
        return str_starts_with($path, '/') && ! str_contains($path, '//')
            && ! preg_match('~[\x00-\x20\x7f?#\\\\]|%(?:2f|5c|25|0[0-9a-f]|1[0-9a-f]|7f)~i', $path)
            && ! preg_match('~(?:^|/)\.{1,2}(?:/|$)~', rawurldecode($path));
    }

    public static function paginate(LengthAwarePaginator $pages, string $canonical): string
    {
        $page = request()->query()['page'] ?? '1';
        abort_unless(is_scalar($page) && preg_match('/\A[1-9][0-9]{0,8}\z/', (string) $page), 400);
        abort_if($pages->currentPage() > $pages->lastPage(), 404);
        $path = explode('?', $canonical, 2)[0];
        parse_str((string) parse_url($canonical, PHP_URL_QUERY), $query);
        $pages->withPath($path)->appends($query);

        return $pages->currentPage() === 1 ? $canonical : $canonical.(str_contains($canonical, '?') ? '&' : '?').'page='.$pages->currentPage();
    }

    private static function base(string $url): ?string
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        return $scheme.'://'.$host.($port === ($scheme === 'https' ? 443 : 80) ? '' : ':'.$port);
    }
}
