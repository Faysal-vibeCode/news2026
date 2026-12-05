@extends('layouts.admin')
@section('title','AI Providers — '.config('app.name'))
@section('content')
@include('admin.ai.nav')
<section class="admin-card p-3 p-lg-4"><div class="d-flex flex-wrap justify-content-between gap-2"><h1 class="h4">AI Providers &amp; Connections</h1><a class="btn btn-admin-red" href="{{ route('admin.ai.providers.create') }}">Add Provider</a></div>
<p class="small mt-3">{{ $testOnly ? 'ISOLATED TEST TRANSPORT — responses are synthetic, never live verification.' : (config('ai.live_requests_enabled') ? 'Live requests are enabled for explicit confirmed actions.' : 'Live API requests are disabled. Configuration can be saved without making a request.') }} No model is enabled automatically. Fallback and automatic retries are disabled.</p>
<div class="admin-table-wrap" tabindex="0" role="region" aria-label="AI providers"><table class="table admin-ai-table"><thead><tr><th scope="col">Provider / Model</th><th scope="col">Credential / State</th><th scope="col">Connection</th><th scope="col">Actions</th></tr></thead><tbody>
@forelse($providers as $provider)<tr><td>{{ $provider->display_name }}<br><small>{{ $provider->provider_key }} · {{ $provider->model_identifier ?: 'No model selected' }}</small>@if((int)$defaultId === $provider->id)<br>Default text provider @endif</td><td>{{ ($provider->settings_json['auth_method'] ?? '') === 'workload_identity' ? 'Server workload identity' : ($provider->getRawOriginal('encrypted_credentials') ? 'Configured API key (encrypted)' : 'No API key configured') }}<br>{{ $provider->is_active ? 'Active' : 'Disabled' }}</td><td>{{ app(\App\Services\Ai\ProviderConfiguration::class)->status($provider) }}<br><small>{{ $provider->settings_json['connection']['checked_at'] ?? 'Not tested' }}</small></td><td><a class="btn btn-outline-dark" href="{{ route('admin.ai.providers.edit',$provider) }}">Edit Provider</a></td></tr>@empty<tr><td colspan="4">No providers configured. Add an approved provider to begin.</td></tr>@endforelse
</tbody></table></div></section>
<section class="admin-card p-3 p-lg-4 mt-3">
    <h2 class="h5">Default providers and models</h2>
    <form method="POST" action="{{ route('admin.ai.providers.defaults') }}" data-single-submit>
        @csrf
        <div class="row g-3">
            @foreach (\App\Services\Ai\ProviderConfiguration::DEFAULT_TASKS as $task => $label)
                <div class="col-12 col-xl-6">
                    <label for="default-{{ $task }}" class="form-label">{{ $label }}</label>
                    <select class="form-select" id="default-{{ $task }}" name="defaults[{{ $task }}]">
                        <option value="">Choose in the editor</option>
                        @foreach ($providers as $provider)
                            @if (app(\App\Services\Ai\ProviderConfiguration::class)->ready($provider) && ($task !== 'image' || app(\App\Services\Ai\EditorImage::class)->available($provider,config('ai.image_model'))))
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
</section>
@endsection
