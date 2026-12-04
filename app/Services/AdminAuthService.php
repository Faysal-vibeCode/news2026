<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Coordinates administrative login, throttling, session lifecycle, logout, and password rotation.
 */
class AdminAuthService
{
    public const GENERIC_LOGIN_ERROR = 'The provided credentials are invalid or your account is not authorized for administrative access.';

    public function __construct(
        private readonly AuditLogService $auditLogs
    ) {}

    /**
     * Authenticate an active administrative user with dual-key throttling and session regeneration.
     *
     * @return array{status: 'authenticated'|'failed'|'throttled', user?: User, retryAfter?: int}
     */
    public function attemptLogin(Request $request, string $email, #[\SensitiveParameter] string $password): array
    {
        $normalizedEmail = mb_strtolower(trim($email));
        $ip = (string) ($request->ip() ?: 'unknown');
        $correlationId = $this->correlationId($request);

        $maxAttempts = max(1, (int) config('auth.admin_login.max_attempts', 5));
        $ipMaxAttempts = max(1, (int) config('auth.admin_login.ip_max_attempts', 20));
        $decaySeconds = max(10, (int) config('auth.admin_login.decay_seconds', 60));

        $accountKey = 'admin-login:account:'.hash('sha256', $normalizedEmail.'|'.$ip);
        $ipKey = 'admin-login:ip:'.hash('sha256', $ip);

        if (RateLimiter::tooManyAttempts($accountKey, $maxAttempts)
            || RateLimiter::tooManyAttempts($ipKey, $ipMaxAttempts)) {
            $retryAfter = max(RateLimiter::availableIn($accountKey), RateLimiter::availableIn($ipKey));

            $this->auditLogs->record(
                action: 'auth.login_throttled',
                entityType: 'auth',
                entityId: null,
                changes: [
                    'email_hash' => hash('sha256', $normalizedEmail),
                    'retry_after' => $retryAfter,
                ],
                actorId: null,
                actorType: 'guest',
                correlationId: $correlationId,
                ipAddress: $ip
            );

            Log::warning('Administrative login rate limit triggered.', [
                'email_hash' => hash('sha256', $normalizedEmail),
                'retry_after' => $retryAfter,
            ]);

            return [
                'status' => 'throttled',
                'retryAfter' => $retryAfter,
            ];
        }

        $authenticated = Auth::guard('web')->attemptWhen(
            ['email' => $normalizedEmail, 'password' => $password],
            static fn (User $candidate): bool => $candidate->isActive() && $candidate->canAccessAdmin(),
            false
        );

        if ($authenticated) {
            RateLimiter::clear($accountKey);

            if ($request->hasSession()) {
                $request->session()->regenerate();
            }

            /** @var User $user */
            $user = Auth::guard('web')->user();
            $user->forceFill(['last_login_at' => now()->utc()])->save();

            $this->auditLogs->record(
                action: 'auth.login_succeeded',
                entityType: 'user',
                entityId: $user->getKey(),
                changes: ['roles' => $user->roles()->pluck('roles.key')->all()],
                actorId: $user->getKey(),
                actorType: 'user',
                correlationId: $correlationId,
                ipAddress: $ip
            );

            Log::info('Administrative user signed in.', [
                'user_id' => $user->getKey(),
            ]);

            return [
                'status' => 'authenticated',
                'user' => $user,
            ];
        }

        RateLimiter::hit($accountKey, $decaySeconds);
        RateLimiter::hit($ipKey, $decaySeconds);

        $candidate = User::query()->where('email', $normalizedEmail)->first(['id', 'status']);
        $reason = match (true) {
            $candidate === null => 'invalid_credentials',
            ! $candidate->isActive() => 'inactive_or_invalid',
            ! $candidate->canAccessAdmin() => 'unauthorized_or_invalid',
            default => 'invalid_credentials',
        };

        $this->auditLogs->record(
            action: 'auth.login_failed',
            entityType: 'auth',
            entityId: $candidate?->getKey(),
            changes: [
                'email_hash' => hash('sha256', $normalizedEmail),
                'reason' => $reason,
            ],
            actorId: null,
            actorType: 'guest',
            correlationId: $correlationId,
            ipAddress: $ip
        );

        Log::warning('Administrative login attempt rejected.', [
            'email_hash' => hash('sha256', $normalizedEmail),
            'reason' => $reason,
        ]);

        return ['status' => 'failed'];
    }

    public function logout(Request $request): void
    {
        $user = $request->user();
        $correlationId = $this->correlationId($request);
        $ip = $request->ip();

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($user !== null) {
            $this->auditLogs->record(
                action: 'auth.logout',
                entityType: 'user',
                entityId: $user->getKey(),
                changes: [],
                actorId: $user->getKey(),
                actorType: 'user',
                correlationId: $correlationId,
                ipAddress: $ip
            );

            Log::info('Administrative user signed out.', [
                'user_id' => $user->getKey(),
            ]);
        }
    }

    public function changePassword(
        Request $request,
        User $user,
        #[\SensitiveParameter] string $newPassword
    ): void {
        $correlationId = $this->correlationId($request);

        DB::transaction(function () use ($request, $user, $newPassword, $correlationId): void {
            $user->forceFill([
                'password' => $newPassword,
                'remember_token' => Str::random(60),
            ])->save();

            $this->auditLogs->record(
                action: 'auth.password_changed',
                entityType: 'user',
                entityId: $user->getKey(),
                changes: ['other_sessions_invalidated' => true],
                actorId: $user->getKey(),
                actorType: 'user',
                correlationId: $correlationId,
                ipAddress: $request->ip()
            );
        });

        Auth::guard('web')->logoutOtherDevices($newPassword);

        if ($request->hasSession()) {
            $request->session()->regenerateToken();
        }

        Log::info('Administrative password updated.', [
            'user_id' => $user->getKey(),
        ]);
    }

    private function correlationId(Request $request): ?string
    {
        $value = $request->attributes->get('correlation_id');

        return is_string($value) ? $value : null;
    }
}
