<?php

namespace App\Http\Middleware;

use App\Services\AuditLogService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Re-verifies active account status and administrative eligibility from DB on every protected request.
 */
class EnsureActiveAdminAccess
{
    public function __construct(
        private readonly AuditLogService $auditLogs
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $sessionUser = $request->user();
        $user = $sessionUser?->fresh();

        if ($user === null) {
            $this->terminateSession($request);

            return $this->denyAccess($request, 'Your session is no longer valid.', 401);
        }

        Auth::guard('web')->setUser($user);

        if (! $user->isActive() || ! $user->canAccessAdmin()) {
            $reason = ! $user->isActive() ? 'account_inactive' : 'admin_permission_revoked';

            $correlationId = $request->attributes->get('correlation_id');
            $this->auditLogs->record(
                action: 'auth.access_revoked',
                entityType: 'user',
                entityId: $user->getKey(),
                changes: ['reason' => $reason],
                actorId: $user->getKey(),
                actorType: 'user',
                correlationId: is_string($correlationId) ? $correlationId : null,
                ipAddress: $request->ip()
            );

            Log::warning('Admin session revoked during active request verification.', [
                'user_id' => $user->getKey(),
                'reason' => $reason,
            ]);

            $this->terminateSession($request);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Administrative access is no longer active for this account.',
                    'request_id' => is_string($correlationId) ? $correlationId : null,
                ], 403);
            }

            return redirect()
                ->route('admin.login')
                ->withErrors([
                    'email' => 'Your administrative access is unavailable. Please contact the system owner.',
                ]);
        }

        return $next($request);
    }

    private function terminateSession(Request $request): void
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    private function denyAccess(Request $request, string $message, int $status): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], $status);
        }

        return redirect()->route('admin.login');
    }
}
