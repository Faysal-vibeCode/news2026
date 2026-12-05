<?php

namespace App\Http\Controllers\Public;

use App\Enums\ArticleContentType;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureLocaleContext;
use App\Services\LocaleResolverService;
use App\Services\PublicContentResolverService;
use App\Support\CmsContent;
use App\Support\InputSanitizer;
use App\Support\PublicNavigation;
use App\Support\PublicUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Stores the reader's active public locale for later requests.
 */
class LocaleController extends Controller
{
    public function switch(Request $request, LocaleResolverService $locales, PublicContentResolverService $content): RedirectResponse
    {
        $requested = $request->input('locale');
        $code = is_string($requested) ? InputSanitizer::normalizeLocaleCode($requested) : null;

        if ($code === null || ! $locales->isActiveLocale($code)) {
            abort(404);
        }

        $default = $locales->resolve()['code'];
        $previousLocale = $request->session()->get(EnsureLocaleContext::SESSION_KEY, $default);
        $destination = $this->destination(url()->previous(), $code, $default, $previousLocale, $content);
        $request->session()->put(EnsureLocaleContext::SESSION_KEY, $code);

        return redirect()->to($destination)->header('Cache-Control', 'private, no-store');
    }

    private function destination(string $previous, string $locale, string $default, string $previousLocale, PublicContentResolverService $content): string
    {
        $home = $locale === $default ? (PublicUrl::origin() ?? '/') : PublicUrl::route('home', [], $locale, $default);
        if (! PublicUrl::sameOrigin($previous)) {
            return $home;
        }
        $path = parse_url($previous, PHP_URL_PATH) ?: '/';
        if (! PublicUrl::safePath($path)) {
            return $home;
        }
        parse_str((string) parse_url($previous, PHP_URL_QUERY), $query);
        $candidate = $query['locale'] ?? $previousLocale;
        if (! is_string($candidate)) {
            return $home;
        }
        $source = InputSanitizer::normalizeLocaleCode($candidate) ?? $default;

        if (preg_match('~\A/(news|blog|category|pages)/([^/]+)\z~', $path, $parts)) {
            if (! isset($query['locale']) && $parts[1] !== 'pages') {
                $source = $default;
            }
            [$route, $slug] = $this->equivalent($parts[1], rawurldecode($parts[2]), $source, $locale, $content);

            return $slug !== null && CmsContent::isValidSlug($slug)
                ? PublicUrl::route($route, ['slug' => $slug], $locale, $default)
                : $home;
        }

        foreach (PublicNavigation::routeKeys() as $key) {
            $route = PublicNavigation::routeName($key);
            if (route($route, [], false) !== $path) {
                continue;
            }
            if (in_array($key, PublicNavigation::PAGE_ROUTE_KEYS, true) && ! $content->findPublishedPageByRouteKey($key, $locale)) {
                return $home;
            }
            $parameters = $key === 'search' && is_string($query['q'] ?? null) ? ['q' => mb_substr($query['q'], 0, 120)] : [];

            return PublicUrl::route($route, $parameters, $locale, isset($query['locale']) ? $default : $locale);
        }

        return $home;
    }

    private function equivalent(string $section, string $slug, string $source, string $locale, PublicContentResolverService $content): array
    {
        if ($section === 'news' || $section === 'blog') {
            $article = $content->findPublishedArticleBySlug($source, $slug, ArticleContentType::from($section));
            $translation = $article?->translations()->where('locale', $locale)->where('verification_status', 'verified')->value('slug');

            return [$section.'.show', $translation];
        }
        if ($section === 'category') {
            $category = $content->findActiveCategoryBySlug($source, $slug);
            $translation = $category?->translations()->where('locale', $locale)->where('is_active', true)->value('slug');

            return ['category.show', $translation];
        }

        $key = $content->findPublishedCustomPageBySlug($source, $slug);
        $page = $key !== null ? $content->findPublishedPageByRouteKey($key, $locale) : null;

        return ['pages.custom', $page?->translations->first()?->slug];
    }
}
