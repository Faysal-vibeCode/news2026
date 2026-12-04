<?php

namespace App\Http\Requests\Admin\Media;

use App\Support\CmsContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('media.manage');
    }

    public function rules(): array
    {
        $rules = ['file' => ['required', 'file', 'max:'.config('media.max_upload_kb')], 'alt_text' => CmsContent::plainRules(255), 'caption' => CmsContent::plainRules(3000), 'attribution' => CmsContent::plainRules(255), 'rights_source' => CmsContent::plainRules(255), 'rights_status' => ['required', Rule::in(['pending', 'cleared', 'restricted'])], 'disk' => ['prohibited'], 'storage_key' => ['prohibited'], 'visibility' => ['prohibited'], 'variants_json' => ['prohibited'], 'uploaded_by' => ['prohibited']];
        if ($this->route('media')) {
            return $rules + ['version' => ['required', 'integer', 'min:1']];
        }

        return $rules + ['upload_token' => ['required', 'uuid']];
    }
}
