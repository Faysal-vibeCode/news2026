@extends('layouts.admin')

@section('title', 'AI Providers & Connections — '.config('app.name'))

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/ai-connections.css') }}">
@endpush

@section('content')
@include('admin.ai.nav')

<section class="ai-connections" aria-labelledby="ai-connections-heading">
    <h1 id="ai-connections-heading" class="visually-hidden">AI Providers &amp; Connections</h1>
    <nav class="ai-connection-tabs" aria-label="Connection methods">
        @foreach ($tabs as $key => $label)
        <a href="{{ route('admin.ai.providers.index', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif>
            @if ($key === 'keys')<x-interface-icon name="key" />@endif
            @if ($key === 'local')<x-interface-icon name="server" />@endif
            {{ $label }}
        </a>
        @endforeach
    </nav>

    <div class="ai-connection-panel">
        @if ($tab === 'sso')
            @include('admin.ai.connection-sso')
        @else
            @php
                $providerSet = match ($tab) {
                    'keys' => ['openai', 'anthropic', 'gemini', 'xai', 'perplexity'],
                    'urls' => ['custom'],
                    default => [$tab],
                };
                $available = isset($definitions[$providerSet[0]]);
            @endphp
            @if ($available)
            <form method="POST" action="{{ route('admin.ai.providers.quick-connect') }}" data-single-submit>
                @csrf
                <input type="hidden" name="tab" value="{{ $tab }}">
                @if ($tab === 'keys')
                    @foreach (array_slice($providerSet, 0, 3) as $key)
                    @include('admin.ai.connection-field', ['key' => $key, 'showModel' => false])
                    @endforeach
                @else
                    @if (in_array($tab, ['local', 'urls'], true))
                    <p class="ai-endpoint-label">Endpoint <code>{{ $definitions[$providerSet[0]]['endpoint'] }}</code></p>
                    @endif
                    @include('admin.ai.connection-field', ['key' => $providerSet[0]])
                @endif
                <button class="btn btn-admin-red ai-connect-button" type="submit">Connect</button>
                @if ($tab === 'keys')
                <details class="ai-more-providers" @if ($errors->hasAny(['api_key.xai', 'api_key.perplexity', 'model.xai', 'model.perplexity'])) open @endif>
                    <summary>View more providers</summary>
                    @foreach (array_slice($providerSet, 3) as $key)
                    @include('admin.ai.connection-field', ['key' => $key, 'showModel' => false])
                    @endforeach
                </details>
                <details class="ai-more-providers" @if ($errors->has('model.*')) open @endif>
                    <summary>Choose models (optional)</summary>
                    @foreach ($providerSet as $key)
                    <div class="mb-2">
                        <label class="ai-provider-label" for="model-{{ $key }}">{{ $definitions[$key]['name'] }} model</label>
                        <input class="ai-connection-input" id="model-{{ $key }}" name="model[{{ $key }}]"
                               value="{{ old('model.'.$key) }}" maxlength="120"
                               placeholder="{{ $providers->get($key)?->model_identifier ?: 'Enter a model ID' }}">
                        @error('model.'.$key)<span class="ai-field-error">{{ $message }}</span>@enderror
                    </div>
                    @endforeach
                </details>
                @endif
                <p class="ai-connection-note">{{ $testOnly || config('ai.live_requests_enabled') ? 'Connect verifies selected models. A live check can use provider credits.' : 'Live requests are disabled. You can save credentials and models now.' }}</p>
            </form>
            @else
            <p class="mb-0">{{ $tab === 'local' ? 'Enable Ollama on the application host to connect a local model.' : 'Configure the approved HTTPS API endpoint on the application host.' }}</p>
            @endif
        @endif
    </div>
</section>

@if ($providers->isNotEmpty())
<details class="admin-card p-3 mt-3" @if (session()->has('status')) open @endif>
    <summary class="fw-semibold">Configured providers</summary>
    <ul class="list-unstyled mb-0 mt-2">
        @foreach ($providers as $provider)
        <li class="admin-list-row d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <strong>{{ $provider->display_name }}</strong>
                <span class="text-secondary">{{ $provider->model_identifier ?: 'Choose a model' }}</span>
                <div class="small">{{ app(\App\Services\Ai\ProviderConfiguration::class)->status($provider) }}</div>
            </div>
            <a class="btn btn-outline-dark btn-sm" href="{{ route('admin.ai.providers.edit', $provider) }}">Manage {{ $provider->display_name }}</a>
        </li>
        @endforeach
    </ul>
</details>
<details class="admin-card p-3 mt-3">
    <summary class="fw-semibold">Default providers and models</summary>
    <form method="POST" class="mt-3" action="{{ route('admin.ai.providers.defaults') }}" data-single-submit>
        @csrf
        <div class="row g-3">
            @foreach (\App\Services\Ai\ProviderConfiguration::DEFAULT_TASKS as $task => $label)
            <div class="col-12 col-xl-6">
                <label for="default-{{ $task }}" class="form-label">{{ $label }}</label>
                <select class="form-select" id="default-{{ $task }}" name="defaults[{{ $task }}]">
                    <option value="">Choose in the editor</option>
                    @foreach ($providers as $provider)
                        @if (app(\App\Services\Ai\ProviderConfiguration::class)->ready($provider) && ($task !== 'image' || app(\App\Services\Ai\EditorImage::class)->available($provider, config('ai.image_model'))))
                        @php($model = $task === 'image' ? config('ai.image_model') : $provider->model_identifier)
                        <option value="{{ $provider->id }}" @selected((int) old('defaults.'.$task, $defaults[$task]['id'] ?? 0) === $provider->id && ($defaults[$task]['model'] ?? $model) === $model)>{{ $provider->display_name }} / {{ $model }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            @endforeach
        </div>
        <button class="btn btn-admin-red mt-3">Save Editor Defaults</button>
    </form>
</details>
@endif
@if ($testOnly)
<p class="small text-secondary mt-3">Isolated test transport. Responses are synthetic.</p>
@endif
@endsection
