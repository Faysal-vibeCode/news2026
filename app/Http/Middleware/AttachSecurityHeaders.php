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
        if (! app()->isProduction() && ($request->routeIs('seo.*') || $request->attributes->has('resolved_locale'))) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }
        if ($request->routeIs('admin.ads.*', 'ads.preferences*')) {
            $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; frame-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
            $response->headers->set('Referrer-Policy', 'no-referrer');
        } elseif ($request->attributes->has('advertising.csp')) {
            $response->headers->set('Content-Security-Policy', $request->attributes->get('advertising.csp'));
            $response->headers->set('Cache-Control', 'private, no-store');
        }
        if ($request->routeIs('admin.password.reset', 'admin.password.store', 'admin.social.callback')) {
            $response->headers->set('Referrer-Policy', 'no-referrer');
        }

        return $response;
    }
}
