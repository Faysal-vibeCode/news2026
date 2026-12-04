<?php

namespace App\Http\Requests\Admin\Auth;

use App\Support\PasswordRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates authenticated administrator password change with current password and Bcrypt byte ceiling.
 */
class UpdateAdminPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->canAccessAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => array_merge(
                PasswordRules::adminPassword(confirmed: true),
                ['different:current_password']
            ),
        ];
    }
}
