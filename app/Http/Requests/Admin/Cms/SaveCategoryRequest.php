<?php

namespace App\Http\Requests\Admin\Cms;

use App\Support\CmsContent;
use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;

class SaveCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('categories.manage');
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('slug') && is_string($this->input('name'))) {
            $this->merge(['slug' => mb_substr(InputSanitizer::prepareSlug($this->input('name')), 0, 170)]);
        }
    }

    public function rules(): array
    {
        return [
            'version' => ['nullable', 'string', 'size:64'],
            'locale' => ['required', 'string', CmsContent::localeRule()],
            'name' => CmsContent::plainRules(120, true),
            'slug' => CmsContent::slugRules(),
            'description' => CmsContent::plainRules(3000),
            'seo_title' => CmsContent::plainRules(255),
            'seo_description' => CmsContent::plainRules(500),
            'sort_order' => ['required', 'integer', 'between:0,100000'],
            'is_active' => ['required', 'boolean'],
            'translation_active' => ['required', 'boolean'],
        ];
    }
}
