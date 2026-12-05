<?php

namespace App\Http\Middleware;

use App\Services\LocaleResolverService;
use App\Support\InputSanitizer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Attaches resolved global locale metadata onto localized request attributes.
 */
class EnsureLocaleContext
{
    public const SESSION_KEY = 'public_locale';

    public const URL_LOCALE_ROUTES = ['news.show', 'blog.show', 'category.show'];

    public function __construct(
        private readonly LocaleResolverService $localeResolver
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $candidate = $request->route('locale') ?? ($request->query()['locale'] ?? null);

        if ($candidate === null && ! $request->query->has('locale')
            && ! $request->routeIs('seo.feed', ...self::URL_LOCALE_ROUTES) && $request->hasSession()) {
            $sessionLocale = $request->session()->get(self::SESSION_KEY);
            if (is_string($sessionLocale)) {
                $candidate = $sessionLocale;
            }
        }

        $normalized = is_string($candidate) ? InputSanitizer::normalizeLocaleCode($candidate) : null;

        $request->attributes->set(LocaleResolverService::ACTIVE_LOCALES_ATTRIBUTE, $this->localeResolver->activeLocales());
        $resolved = $this->localeResolver->resolve($normalized);
        abort_if($request->query->has('locale') && ($normalized === null || strcasecmp($normalized, $resolved['code']) !== 0), 404);
        $request->attributes->set('resolved_locale', $resolved);
        app()->setLocale($resolved['code']);

        $response = $next($request);
        if (! $request->query->has('locale') && ! $resolved['is_default']) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }
}
