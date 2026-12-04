<?php

namespace App\Http\Requests\Admin\Research;

use App\Support\CmsContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('ai.manage');
    }

    public function rules(): array
    {
        return ['version' => ['required', 'integer', 'min:1'], 'claim_text' => CmsContent::plainRules(1000, true), 'event_at' => ['nullable', 'string', 'max:100'], 'event_date_confirmed' => ['required', 'boolean'], 'review_notes' => CmsContent::plainRules(2000, true), 'links' => ['required', 'array', 'min:1', 'max:8'], 'links.*' => ['array:evidence_id,stance,quote'], 'links.*.evidence_id' => ['required', 'integer', 'distinct'], 'links.*.stance' => ['required', Rule::in(['supports', 'contradicts', 'context'])], 'links.*.quote' => CmsContent::plainRules(1000, true), 'confirm' => ['required', Rule::in(['yes'])], 'verified' => ['prohibited']];
    }
}
