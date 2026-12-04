<?php

namespace App\Http\Requests\Admin\Ai;

use App\Models\Article;
use App\Support\CmsContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('ai.manage') && $this->user()->can('create', Article::class);
    }

    public function rules(): array
    {
        return [
            'provider_id' => ['required', 'integer', 'exists:ai_providers,id'], 'request_token' => ['required', 'uuid'], 'confirm' => ['required', Rule::in(['yes'])],
            'topic' => CmsContent::plainRules(500, true), 'locale' => ['required', CmsContent::localeRule()], 'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'sources' => ['nullable', 'array', 'max:8'], 'sources.*' => ['array:url,publisher_name,retrieved_at,evidence_excerpt'],
            'sources.*.url' => ['required', 'url:https', 'max:1000', function ($field, $value, $fail): void {
                if (parse_url($value, PHP_URL_USER) || parse_url($value, PHP_URL_PASS)) {
                    $fail('Source URLs must not contain credentials.');
                }
            }],
            'sources.*.publisher_name' => CmsContent::plainRules(255, true), 'sources.*.retrieved_at' => ['required', 'date', 'before_or_equal:now'], 'sources.*.evidence_excerpt' => ['required', 'string', 'max:3000'],
            'status' => ['prohibited'], 'verification_status' => ['prohibited'], 'article_id' => ['prohibited'], 'image_generation' => ['prohibited'], 'fallback' => ['prohibited'], 'tools' => ['prohibited'],
        ];
    }
}
