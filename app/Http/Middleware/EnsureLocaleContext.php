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

    public function __construct(
        private readonly LocaleResolverService $localeResolver
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $candidate = $request->route('locale') ?? $request->query('locale');

        if (! is_string($candidate) && $request->hasSession()) {
            $sessionLocale = $request->session()->get(self::SESSION_KEY);
            if (is_string($sessionLocale)) {
                $candidate = $sessionLocale;
            }
        }

        $normalized = is_string($candidate) ? InputSanitizer::normalizeLocaleCode($candidate) : null;

        $resolved = $this->localeResolver->resolve($normalized);
        $request->attributes->set('resolved_locale', $resolved);
        app()->setLocale($resolved['code']);

        return $next($request);
    }
}
