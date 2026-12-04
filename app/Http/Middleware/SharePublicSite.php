<?php

namespace App\Http\Middleware;

use App\Services\SiteConfigurationService;
use App\Support\PublicSitePresenter;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shares database-backed public branding and navigation with Blade.
 */
class SharePublicSite
{
    public function __construct(
        private readonly SiteConfigurationService $siteConfig,
        private readonly PublicSitePresenter $presenter
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $resolved = $request->attributes->get('resolved_locale');
        $code = is_array($resolved) && is_string($resolved['code'] ?? null)
            ? $resolved['code']
            : app()->getLocale();

        $bundle = $this->siteConfig->getPublicBundle($code);
        $site = $this->presenter->compose($bundle);

        view()->share('publicSite', $site);
        view()->share('publicLocale', $bundle['locale']['code'] ?? $code);
        view()->share('publicDirection', $bundle['locale']['direction'] ?? 'ltr');

        return $next($request);
    }
}
