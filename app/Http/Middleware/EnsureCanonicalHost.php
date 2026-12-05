<?php

namespace App\Http\Middleware;

use App\Support\PublicUrl;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureCanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction()) {
            $origin = PublicUrl::origin();
            abort_unless($origin !== null && $request->getHost() === parse_url($origin, PHP_URL_HOST), 400);
        }

        return $next($request);
    }
}
