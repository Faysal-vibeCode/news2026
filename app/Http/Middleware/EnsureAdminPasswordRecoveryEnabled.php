<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Admin\Auth\PasswordRecoveryController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures password recovery endpoints stay hidden unless approved and operationally backed.
 */
class EnsureAdminPasswordRecoveryEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! PasswordRecoveryController::isOperational()) {
            abort(404);
        }

        return $next($request);
    }
}
