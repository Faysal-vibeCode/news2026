<?php

namespace App\Http\Requests\Admin\Ai;

use App\Services\Ai\ClaudeOAuth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProviderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('ai.manage');
    }

    public function rules(): array
    {
        $record = $this->route('provider');

        return [
            'provider_key' => ['required', Rule::in(array_keys(config('ai.providers'))), Rule::unique('ai_providers')->ignore($record?->id)],
            'display_name' => ['required', 'string', 'max:120', 'not_regex:/[<>]/'],
            'endpoint' => ['required', 'string', 'max:255', function ($field, $value, $fail): void {
                if (! is_string($this->input('provider_key')) || ! isset(config('ai.providers')[$this->input('provider_key')]) || $value !== config('ai.providers.'.$this->input('provider_key').'.endpoint')) {
                    $fail('Use the approved official endpoint for this provider. Custom endpoints require separate approval.');
                }
            }],
            'auth_method' => ['sometimes', 'required', Rule::in(['api_key', 'workload_identity', ClaudeOAuth::METHOD])],
            'api_key' => ['prohibited_if:auth_method,workload_identity,'.ClaudeOAuth::METHOD, 'prohibited_if:provider_key,local', 'nullable', 'string', 'min:8', 'max:512', 'regex:/^[\x21-\x7E]+$/D'],
            'model_identifier' => ['nullable', 'string', 'max:120', 'regex:#^[A-Za-z0-9][A-Za-z0-9_./:-]*$#D', 'not_regex:/\.\./'],
            'model_documentation_url' => ['nullable', 'url:https', 'max:500', function ($field, $value, $fail): void {
                $host = parse_url($value, PHP_URL_HOST);
                if (! in_array($host, ['developers.openai.com', 'platform.openai.com', 'platform.claude.com', 'docs.anthropic.com', 'ai.google.dev', 'aistudio.google.com', 'docs.x.ai', 'docs.grok.com', 'docs.perplexity.ai', 'openrouter.ai', 'omnirouter.app', 'docs.ollama.com'], true) || parse_url($value, PHP_URL_USER)) {
                    $fail('Use an official provider model-documentation URL.');
                }
            }],
            'is_active' => ['required', 'boolean'], 'structured_output' => ['required', 'boolean', function ($field, $value, $fail): void {
                if ($value && $this->input('provider_key') === 'perplexity') {
                    $fail('This adapter uses validated JSON text; native Perplexity schema mode is not implemented.');
                }
            }],
            'daily_quota_limit' => ['required', 'integer', 'between:1,1000'], 'timeout_seconds' => ['required', 'integer', 'between:5,90'],
            'max_output_tokens' => ['required', 'integer', 'between:256,8000'], 'daily_token_limit' => ['required', 'integer', 'between:1024,10000000'], 'max_concurrent' => ['required', 'integer', 'between:1,3'],
            'editorial_instructions' => ['nullable', 'string', 'max:2000'], 'version' => [$record ? 'required' : 'nullable', 'integer', 'min:1'],
            'encrypted_credentials' => ['prohibited'], 'settings_json' => ['prohibited'], 'schedule_cron' => ['prohibited'], 'fallback_enabled' => ['prohibited'], 'connection' => ['prohibited'],
        ];
    }
}
