<?php

namespace App\Http\Requests\Admin\Research;

use App\Support\CmsContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('ai.manage');
    }

    public function rules(): array
    {
        return ['name' => CmsContent::plainRules(120, true), 'feed_url' => ['required', 'string', 'max:1000', 'url:https'], 'source_type' => ['required', Rule::in(['primary', 'official', 'secondary'])], 'ownership_group' => CmsContent::plainRules(120, true), 'rights_notes' => CmsContent::plainRules(2000, true), 'is_active' => ['required', 'boolean'], 'version' => ['nullable', 'integer', 'min:1'], 'confirm' => ['required', Rule::in(['yes'])], 'credentials' => ['prohibited'], 'custom_endpoint' => ['prohibited']];
    }
}
