<?php

namespace App\Http\Requests\Admin\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFooterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasPermission('settings.manage');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('footer_description'))) {
            $this->merge(['footer_description' => $this->blank($this->input('footer_description'))]);
        }
        $this->merge([
            'public_email' => $this->blank($this->input('public_email')),
            'public_phone' => $this->blank($this->input('public_phone')),
            'public_address' => $this->blank($this->input('public_address')),
            'copyright_text' => $this->blank($this->input('copyright_text')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'footer_description' => ['sometimes', 'nullable', 'string', 'max:240', 'not_regex:/[<>]/'],
            'public_email' => ['nullable', 'string', 'max:190', 'email:filter'],
            'public_phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+().\-\s]{0,40}$/'],
            'public_address' => ['nullable', 'string', 'max:180', 'not_regex:/[<>]/'],
            'copyright_text' => ['nullable', 'string', 'max:180', 'not_regex:/[<>]/'],
        ];
    }

    private function blank(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }
}
