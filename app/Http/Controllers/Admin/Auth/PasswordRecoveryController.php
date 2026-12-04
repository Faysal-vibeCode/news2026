<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\ForgotAdminPasswordRequest;
use App\Http\Requests\Admin\Auth\ResetAdminPasswordRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Handles config-gated administrative password recovery via Laravel's Password broker.
 */
class PasswordRecoveryController extends Controller
{
    public const GENERIC_RESET_STATUS = 'If an eligible administrative account matches that email address, password reset instructions have been queued.';

    public static function isOperational(): bool
    {
        if (! (bool) config('auth.admin_recovery.enabled', false)) {
            return false;
        }

        if (app()->isProduction()) {
            $mailer = (string) config('mail.default', 'log');

            return ! in_array($mailer, ['log', 'array', 'null'], true);
        }

        return true;
    }

    public function requestForm(): View
    {
        return view('admin.auth.forgot-password');
    }

    public function sendResetLink(ForgotAdminPasswordRequest $request, AuditLogService $auditLogs): RedirectResponse
    {
        $email = (string) $request->validated('email');
        $candidate = User::query()->where('email', $email)->first();

        if ($candidate !== null && $candidate->isActive() && $candidate->canAccessAdmin()) {
            Password::broker()->sendResetLink(['email' => $email]);
        }

        $auditLogs->record(
            action: 'auth.password_reset_requested',
            entityType: 'auth',
            entityId: null,
            changes: [
                'email_hash' => hash('sha256', $email),
                'eligible_found' => $candidate !== null && $candidate->isActive() && $candidate->canAccessAdmin(),
            ],
            actorId: null,
            actorType: 'guest',
            correlationId: $this->requestId($request),
            ipAddress: $request->ip()
        );

        return back()->with('status', self::GENERIC_RESET_STATUS);
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('admin.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(ResetAdminPasswordRequest $request, AuditLogService $auditLogs): RedirectResponse
    {
        $email = (string) $request->validated('email');
        $candidate = User::query()->where('email', $email)->first();

        if ($candidate === null || ! $candidate->isActive() || ! $candidate->canAccessAdmin()) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('This password reset token is invalid or unavailable.')]);
        }

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $newPassword) use ($request, $auditLogs): void {
                DB::transaction(function () use ($user, $newPassword, $request, $auditLogs): void {
                    $user->forceFill([
                        'password' => $newPassword,
                        'remember_token' => Str::random(60),
                    ])->save();

                    if (config('session.driver') === 'database') {
                        DB::table((string) config('session.table', 'sessions'))
                            ->where('user_id', $user->getKey())
                            ->delete();
                    }

                    $auditLogs->record(
                        action: 'auth.password_reset_completed',
                        entityType: 'user',
                        entityId: $user->getKey(),
                        changes: ['sessions_cleared' => true],
                        actorId: $user->getKey(),
                        actorType: 'user',
                        correlationId: $this->requestId($request),
                        ipAddress: $request->ip()
                    );
                });

                event(new PasswordReset($user));
                Log::info('Administrative password reset completed.', ['user_id' => $user->getKey()]);
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('admin.login')
                ->with('status', __($status));
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => [__($status)]]);
    }
}
