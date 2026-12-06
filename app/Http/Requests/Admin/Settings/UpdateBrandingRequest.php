<?php

namespace App\Http\Requests\Admin\Settings;

use App\Models\Media;
use App\Support\PublicMediaPresenter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class UpdateBrandingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasPermission('settings.manage');
    }

    protected function prepareForValidation(): void
    {
        $values = [];
        foreach ($this->fields() as $key) {
            $value = $this->input($key);
            $values[$key] = in_array($key, ['logo_media_id', 'favicon_media_id'], true) && in_array($value, [0, '0'], true)
                ? null
                : (is_string($value) ? (trim($value) !== '' ? trim($value) : null) : $value);
        }
        $this->merge($values);
    }

    public function section(): string
    {
        return match (true) {
            $this->routeIs('admin.settings.company.update') => 'company',
            $this->routeIs('admin.settings.logo.update') => 'logo',
            default => 'branding',
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return Arr::only([
            'brand_name' => ['nullable', 'string', 'max:80', 'not_regex:/[<>]/'],
            'tagline' => ['nullable', 'string', 'max:240', 'not_regex:/[<>]/'],
            'copyright_text' => ['nullable', 'string', 'max:180', 'not_regex:/[<>]/'],
            'logo_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'favicon_media_id' => ['nullable', 'integer', 'exists:media,id'],
        ], $this->fields());
    }

    public function withValidator($validator): void
    {
        if ($this->section() === 'company') {
            return;
        }
        $validator->after(function ($validator): void {
            foreach (['logo_media_id', 'favicon_media_id'] as $field) {
                $id = $this->input($field);
                if ($id === null || $validator->errors()->has($field)) {
                    continue;
                }

                $media = Media::query()->find((int) $id);
                if ($media === null || PublicMediaPresenter::publicUrl($media) === null) {
                    $validator->errors()->add($field, 'Select a public image with cleared rights.');
                }
            }
        });
    }

    private function fields(): array
    {
        $company = ['brand_name', 'tagline', 'copyright_text'];
        $logo = ['logo_media_id', 'favicon_media_id'];

        return match ($this->section()) {
            'company' => $company,
            'logo' => $logo,
            default => [...$company, ...$logo],
        };
    }
}
