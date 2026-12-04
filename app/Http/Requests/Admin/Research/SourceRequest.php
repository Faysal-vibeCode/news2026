<?php

namespace App\Http\Requests\Admin\Research;

use App\Services\Research\SourceCredibility;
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
        $rules = ['name' => CmsContent::plainRules(120, true), 'feed_url' => ['required', 'string', 'max:1000', 'url:https'], 'source_type' => ['required', Rule::in(['primary', 'official', 'secondary'])], 'ownership_group' => CmsContent::plainRules(120, true), 'rights_notes' => CmsContent::plainRules(2000, true), 'is_active' => ['required', 'boolean'], 'version' => ['nullable', 'integer', 'min:1'], 'confirm' => ['required', Rule::in(['yes'])], 'credentials' => ['prohibited'], 'custom_endpoint' => ['prohibited'], 'credibility_confirm' => [Rule::requiredIf($this->boolean('is_active')), Rule::in(['yes'])]];
        foreach (SourceCredibility::FIELDS as $key => $label) {
            $rules['credibility_'.$key] = array_merge(CmsContent::plainRules(1000), [Rule::requiredIf($this->boolean('is_active'))]);
        }

        return $rules;
    }
}
