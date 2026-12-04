<?php

namespace App\Http\Requests\Admin\Auth;

use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates and normalizes password reset link requests.
 */
class ForgotAdminPasswordRequest extends FormRequest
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
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }
}
