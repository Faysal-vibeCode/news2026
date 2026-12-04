<?php

namespace App\Http\Requests\Admin\Auth;

use App\Support\InputSanitizer;
use App\Support\PasswordRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates password reset token completion without silent truncation.
 */
class ResetAdminPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawEmail = $this->input('email');
        if (is_string($rawEmail)) {
            $cleanEmail = InputSanitizer::trimNullable($rawEmail);
            $this->merge([
                'email' => $cleanEmail !== null ? mb_strtolower($cleanEmail) : null,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => PasswordRules::adminPassword(confirmed: true),
        ];
    }
}
