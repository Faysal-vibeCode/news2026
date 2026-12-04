<?php

namespace App\Http\Requests\Admin\Settings;

use App\Models\Media;
use App\Support\PublicMediaPresenter;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBrandingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasPermission('settings.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'brand_name' => $this->blankToNull('brand_name'),
            'tagline' => $this->blankToNull('tagline'),
            'copyright_text' => $this->blankToNull('copyright_text'),
            'logo_media_id' => $this->blankMedia('logo_media_id'),
            'favicon_media_id' => $this->blankMedia('favicon_media_id'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'brand_name' => ['nullable', 'string', 'max:80', 'not_regex:/[<>]/'],
            'tagline' => ['nullable', 'string', 'max:240', 'not_regex:/[<>]/'],
            'copyright_text' => ['nullable', 'string', 'max:180', 'not_regex:/[<>]/'],
            'logo_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'favicon_media_id' => ['nullable', 'integer', 'exists:media,id'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            foreach (['logo_media_id' => 'logo', 'favicon_media_id' => 'favicon'] as $field => $label) {
                $id = $this->input($field);
                if ($id === null) {
                    continue;
                }

                $media = Media::query()->find((int) $id);
                if ($media === null || PublicMediaPresenter::publicUrl($media) === null) {
                    $validator->errors()->add($field, 'Select a public image with cleared rights.');
                }
            }
        });
    }

    private function blankToNull(string $key): ?string
    {
        $value = $this->input($key);
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }

    private function blankMedia(string $key): ?int
    {
        $value = $this->input($key);
        if ($value === null || $value === '' || $value === '0' || $value === 0) {
            return null;
        }

        return is_numeric($value) ? (int) $value : null;
    }
}
