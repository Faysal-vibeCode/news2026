<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies baseline HTTP security response headers without heavy runtime overhead.
 */
class AttachSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff', false);
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()', false);
        if ($request->is('admin', 'admin/*', 'api/*', 'advertising-preferences*') || $response->getStatusCode() >= 400) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
        } elseif (! app()->isProduction() && ($request->routeIs('seo.*') || $request->attributes->has('resolved_locale'))) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }
        if ($request->routeIs('admin.ads.*', 'ads.preferences*')) {
            $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; frame-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
            $response->headers->set('Referrer-Policy', 'no-referrer');
        } elseif ($request->attributes->has('advertising.csp')) {
            $response->headers->set('Content-Security-Policy', $request->attributes->get('advertising.csp'));
            $response->headers->set('Cache-Control', 'private, no-store');
        } elseif (! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', $this->baselineCsp($request));
        }
        if ($request->routeIs('admin.password.reset', 'admin.password.store', 'admin.social.callback')) {
            $response->headers->set('Referrer-Policy', 'no-referrer');
        }

        return $response;
    }

    private function baselineCsp(Request $request): string
    {
        $mediaOrigin = $this->configuredMediaOrigin();
        $isAdmin = $request->is('admin', 'admin/*');
        $frameSrc = $isAdmin ? "'self'" : "'none'";
        $formAction = $request->routeIs('admin.social.*')
            ? "'self' https://www.facebook.com https://x.com https://www.instagram.com https://www.linkedin.com https://www.pinterest.com https://threads.com"
            : "'self'";

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data:".$mediaOrigin,
            "object-src 'none'",
            'frame-src '.$frameSrc,
            "base-uri 'none'",
            'form-action '.$formAction,
            "frame-ancestors 'self'",
        ]);
    }

    private function configuredMediaOrigin(): string
    {
        $publicDisk = (string) config('media.public_disk', 'public');
        $url = config('filesystems.disks.'.$publicDisk.'.url');
        if (! is_string($url) || $url === '') {
            return '';
        }

        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || $host === '' || str_ends_with($host, '.r2.dev')) {
            return '';
        }

        $port = isset($parts['port']) ? ':'.(int) $parts['port'] : '';

        return ' https://'.$host.$port;
    }
}
