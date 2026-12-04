<?php

namespace App\Http\Controllers\Admin\Security;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\UpdateAdminPasswordRequest;
use App\Services\AdminAuthService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Handles authenticated administrator password change with current-password verification.
 */
class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('admin.security.password');
    }

    public function update(UpdateAdminPasswordRequest $request, AdminAuthService $authService): RedirectResponse
    {
        $authService->changePassword(
            $request,
            $request->user(),
            (string) $request->input('password')
        );

        return redirect()
            ->route('admin.password.edit')
            ->with('status', 'Password updated securely. Active sessions on other devices have been invalidated.');
    }
}
