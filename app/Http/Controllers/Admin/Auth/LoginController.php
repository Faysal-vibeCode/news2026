<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\AdminLoginRequest;
use App\Services\AdminAuthService;
use App\Support\RedirectTarget;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/**
 * Handles administrative session sign-in and CSRF-protected sign-out.
 */
class LoginController extends Controller
{
    public function show(): View
    {
        return view('admin.auth.login', [
            'recoveryOperational' => PasswordRecoveryController::isOperational(),
        ]);
    }

    public function store(AdminLoginRequest $request, AdminAuthService $authService): RedirectResponse|Response
    {
        $result = $authService->attemptLogin(
            $request,
            (string) $request->validated('email'),
            (string) $request->input('password')
        );

        if ($result['status'] === 'throttled') {
            $seconds = $result['retryAfter'] ?? 60;
            $errors = (new ViewErrorBag)->put(
                'default',
                new MessageBag([
                    'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
                ])
            );

            return response()
                ->view('admin.auth.login', [
                    'recoveryOperational' => PasswordRecoveryController::isOperational(),
                    'errors' => $errors,
                    'prefilledEmail' => $request->validated('email'),
                ], 429)
                ->header('Retry-After', (string) $seconds);
        }

        if ($result['status'] !== 'authenticated') {
            return back()
                ->withErrors(['email' => AdminAuthService::GENERIC_LOGIN_ERROR])
                ->onlyInput('email');
        }

        $intended = $request->hasSession() ? $request->session()->pull('url.intended') : null;
        $target = RedirectTarget::safeAdminPath(is_string($intended) ? $intended : null, route('admin.dashboard', absolute: false));

        return redirect()->to($target);
    }

    public function destroy(Request $request, AdminAuthService $authService): RedirectResponse
    {
        $authService->logout($request);

        return redirect()
            ->route('admin.login')
            ->with('status', 'You have been signed out securely.');
    }
}
