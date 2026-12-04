<?php

namespace App\Http\Requests\Admin\Settings;

use App\Services\AdminWebsiteSettingsService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateHomepageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasPermission('settings.manage');
    }

    protected function prepareForValidation(): void
    {
        $sections = is_array($this->input('sections')) ? $this->input('sections') : [];
        foreach (AdminWebsiteSettingsService::SECTION_KEYS as $key) {
            $current = is_array($sections[$key] ?? null) ? $sections[$key] : [];
            $current['visible'] = $this->boolean('sections.'.$key.'.visible');
            if (in_array($key, AdminWebsiteSettingsService::TITLE_KEYS, true)) {
                $current['title'] = $this->blank($current['title'] ?? null);
            }
            if (in_array($key, AdminWebsiteSettingsService::SEE_ALL_KEYS, true)) {
                $current['see_all'] = $this->blank($current['see_all'] ?? null);
            }
            $sections[$key] = $current;
        }

        $this->merge([
            'hero_heading' => $this->blank($this->input('hero_heading')),
            'hero_supporting_text' => $this->blank($this->input('hero_supporting_text')),
            'search_label' => $this->blank($this->input('search_label')),
            'search_placeholder' => $this->blank($this->input('search_placeholder')),
            'search_button_label' => $this->blank($this->input('search_button_label')),
            'sections' => $sections,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'hero_heading' => ['nullable', 'string', 'max:160', 'not_regex:/[<>]/'],
            'hero_supporting_text' => ['nullable', 'string', 'max:300', 'not_regex:/[<>]/'],
            'search_label' => ['nullable', 'string', 'max:40', 'not_regex:/[<>]/'],
            'search_placeholder' => ['nullable', 'string', 'max:40', 'not_regex:/[<>]/'],
            'search_button_label' => ['nullable', 'string', 'max:40', 'not_regex:/[<>]/'],
            'sections' => ['required', 'array'],
        ];

        foreach (AdminWebsiteSettingsService::SECTION_KEYS as $key) {
            $rules['sections.'.$key.'.visible'] = ['required', 'boolean'];
        }
        foreach (AdminWebsiteSettingsService::TITLE_KEYS as $key) {
            $rules['sections.'.$key.'.title'] = ['nullable', 'string', 'max:80', 'not_regex:/[<>]/'];
        }
        foreach (AdminWebsiteSettingsService::SEE_ALL_KEYS as $key) {
            $rules['sections.'.$key.'.see_all'] = ['nullable', 'string', 'max:40', 'not_regex:/[<>]/'];
        }

        return $rules;
    }

    private function blank(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }
}
