<?php

namespace App\Http\Requests\Admin\Settings;

use App\Models\Media;
use App\Support\PublicMediaPresenter;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSeoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasPermission('settings.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'default_meta_title' => $this->blank($this->input('default_meta_title')),
            'default_meta_description' => $this->blank($this->input('default_meta_description')),
            'social_share_title' => $this->blank($this->input('social_share_title')),
            'social_share_description' => $this->blank($this->input('social_share_description')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'og_image_media_id' => ['nullable', 'integer', 'exists:media,id', function ($attribute, $value, $fail): void {
                if (! PublicMediaPresenter::publicUrl(Media::find($value))) {
                    $fail('Select a public image with cleared rights.');
                }
            }],
            'default_meta_title' => ['nullable', 'string', 'max:70', 'not_regex:/[<>]/'],
            'default_meta_description' => ['nullable', 'string', 'max:160', 'not_regex:/[<>]/'],
            'social_share_title' => ['nullable', 'string', 'max:70', 'not_regex:/[<>]/'],
            'social_share_description' => ['nullable', 'string', 'max:200', 'not_regex:/[<>]/'],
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
