<?php

namespace App\Http\Requests\Admin;

use App\Support\CmsContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AutomationConfigurationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('ai.manage') && $this->user()->can('settings.manage');
    }

    public function rules(): array
    {
        return ['review_policy' => ['nullable', Rule::in(['human_only', 'primary_secondary'])], 'secondary_provider_id' => ['nullable', 'integer', Rule::exists('ai_providers', 'id')->where('is_active', true)], 'version' => ['required', 'integer', 'min:0'], 'enabled' => ['required', 'boolean'], 'mode' => ['required', Rule::in(['draft_only', 'approved_revisions'])], 'daily_time' => ['required', 'date_format:H:i'], 'timezone' => ['required', Rule::in(\DateTimeZone::listIdentifiers())], 'category_ids' => ['required', 'array', 'min:1', 'max:3'], 'category_ids.*' => ['required', 'integer', 'distinct', Rule::exists('categories', 'id')->where('is_active', true)], 'locales' => ['required', 'array', 'min:1', 'max:2'], 'locales.*' => ['required', 'distinct', CmsContent::localeRule()], 'source_ids' => ['nullable', 'array', 'max:4'], 'source_ids.*' => ['required', 'integer', 'distinct', Rule::exists('research_sources', 'id')->where('is_active', true)], 'provider_id' => ['nullable', 'integer', Rule::exists('ai_providers', 'id')->where('is_active', true)], 'topic' => CmsContent::plainRules(500, true), 'daily_limit' => ['required', 'integer', 'min:1', 'max:10'], 'max_concurrent' => ['required', 'integer', 'min:1', 'max:2'], 'confirm' => ['required', Rule::in(['yes'])], 'publish_without_review' => ['prohibited'], 'retention_enabled' => ['prohibited'], 'live_requests_enabled' => ['prohibited']];
    }
}
