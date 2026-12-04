<?php

namespace App\Http\Requests\Admin\Cms;

use App\Support\CmsContent;
use App\Support\InputSanitizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('pages.manage');
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('slug') && ! $this->route('page') && is_string($this->input('title'))) {
            $this->merge(['slug' => mb_substr(InputSanitizer::prepareSlug($this->input('title')), 0, 90)]);
        }
    }

    public function rules(): array
    {
        return [
            'revision_id' => ['required', 'integer', 'min:0'],
            'locale' => ['required', 'string', CmsContent::localeRule()],
            'title' => CmsContent::plainRules(255, true),
            'slug' => ['nullable', ...array_slice(CmsContent::slugRules(), 1)],
            'body_sanitized' => ['nullable', 'string', 'max:200000'],
            'page_group' => ['required', Rule::in(['public', 'legal', 'editorial', 'system_template'])],
            'seo_title' => CmsContent::plainRules(255),
            'seo_description' => CmsContent::plainRules(500),
            'canonical_url' => CmsContent::canonicalRules(),
            'robots_directive' => ['required', Rule::in(['index,follow', 'noindex,follow', 'noindex,nofollow'])],
            'effective_at' => ['nullable', 'date', 'before_or_equal:now'],
            'change_note' => CmsContent::plainRules(255, true),
            'featured_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'faq_items' => ['nullable', 'array', 'max:30'],
            'faq_items.*' => ['array:question,answer'],
            'faq_items.*.question' => CmsContent::plainRules(500, true),
            'faq_items.*.answer' => CmsContent::plainRules(5000, true),
            'search_placeholder' => CmsContent::plainRules(120),
            'empty_message' => CmsContent::plainRules(500),
            'status' => ['prohibited'], 'is_system_mandatory' => ['prohibited'], 'template_key' => ['prohibited'], 'route_key' => ['prohibited'],
        ];
    }
}
