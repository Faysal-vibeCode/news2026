@php
    $record = $providers->get($key);
    $name = $definitions[$key]['name'];
    $credentialPage = [
        'openai' => 'https://platform.openai.com/api-keys',
        'anthropic' => 'https://platform.claude.com/settings/keys',
        'gemini' => 'https://aistudio.google.com/api-keys',
        'xai' => 'https://console.x.ai/',
        'perplexity' => 'https://console.perplexity.ai/',
        'openrouter' => 'https://openrouter.ai/settings/keys',
        'omnirouter' => 'https://omnirouter.app/docs',
    ][$key] ?? null;
@endphp
<div class="ai-connection-field">
    @if ($record)<input type="hidden" name="version[{{ $key }}]" value="{{ $record->lock_version }}">@endif
    @if ($key !== 'local')
    <label class="ai-provider-label" for="key-{{ $key }}">
        <x-interface-icon :name="$key === 'gemini' ? 'sparkles' : 'key'" />
        {{ $name }} <span class="visually-hidden">API key</span>
    </label>
    <input class="ai-connection-input" id="key-{{ $key }}" name="api_key[{{ $key }}]" type="password"
           maxlength="512" autocomplete="new-password" placeholder="Enter your {{ $name }} API key"
           @error('api_key.'.$key) aria-invalid="true" aria-describedby="key-error-{{ $key }}" @enderror>
    @error('api_key.'.$key)<span class="ai-field-error" id="key-error-{{ $key }}">{{ $message }}</span>@enderror
    @if ($credentialPage)<a class="ai-provider-help" href="{{ $credentialPage }}" target="_blank" rel="noopener noreferrer">Create a {{ $name }} API key</a>@endif
    @endif

    @if ($showModel ?? true)
    <label class="ai-provider-label mt-3" for="model-{{ $key }}">{{ $name }} model @if ($key !== 'local')<span class="small fw-normal">(optional)</span>@endif</label>
    <input class="ai-connection-input" id="model-{{ $key }}" name="model[{{ $key }}]" value="{{ old('model.'.$key) }}"
           maxlength="120" placeholder="{{ $record?->model_identifier ?: 'Enter a model ID' }}" @required($key === 'local')>
    @error('model.'.$key)<span class="ai-field-error">{{ $message }}</span>@enderror
    @endif
</div>
