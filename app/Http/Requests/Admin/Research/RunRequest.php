<?php

namespace App\Http\Requests\Admin\Research;

use App\Support\CmsContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('ai.manage');
    }

    public function rules(): array
    {
        return ['request_token' => ['required', 'uuid'], 'topic' => CmsContent::plainRules(500, true), 'locale' => ['required', CmsContent::localeRule()], 'planned_for' => ['nullable', 'date_format:Y-m-d'], 'source_ids' => ['required', 'array', 'min:1', 'max:4'], 'source_ids.*' => ['required', 'integer', 'distinct', Rule::exists('research_sources', 'id')->where('is_active', true)], 'confirm' => ['required', Rule::in(['yes'])], 'tools' => ['prohibited'], 'publish' => ['prohibited']];
    }
}
