<?php

namespace App\Http\Requests\Foundation;

use App\Http\Requests\Concerns\NormalizesInput;
use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates optional locale query parameter on the public system status endpoint.
 */
class ResolveSystemStatusRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('locale') && is_string($this->input('locale'))) {
            $this->merge([
                'locale' => InputSanitizer::normalizeLocaleCode($this->input('locale')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'locale' => [
                'nullable',
                'string',
                'max:16',
                'regex:/^[a-z]{2,3}(?:-[A-Za-z0-9]{2,8})*$/',
                Rule::exists('locales', 'code')->where('is_active', true),
            ],
        ];
    }
}
