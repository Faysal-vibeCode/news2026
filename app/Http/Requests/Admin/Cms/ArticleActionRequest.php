<?php

namespace App\Http\Requests\Admin\Cms;

use App\Support\CmsContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ArticleActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $action = $this->route('action');
        $article = $this->route('article');

        return match ($action) {
            'verify', 'reject' => $this->user()->can('articles.verify') && $this->user()->can('update', $article),
            'approve', 'publish', 'schedule', 'cancel-schedule', 'withdraw' => $this->user()->can('publish', $article),
            'delete' => $this->user()->can('delete', $article),
            default => $this->user()->can('update', $article),
        };
    }

    public function rules(): array
    {
        return [
            'revision_id' => ['required', 'integer', 'min:0'],
            'confirm' => ['required', Rule::in(['yes'])],
            'notes' => CmsContent::plainRules(5000, in_array($this->route('action'), ['verify', 'reject', 'approve', 'withdraw'], true)),
            'scheduled_at' => ['required_if:operation,schedule', 'nullable', 'date', 'after:now'],
        ];
    }
}
