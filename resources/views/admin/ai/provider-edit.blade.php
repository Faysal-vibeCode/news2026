@extends('layouts.admin')
@section('title','AI Provider Configuration — '.config('app.name'))
@section('content')
@include('admin.ai.nav')
<section class="admin-card p-3 p-lg-4 mb-3"><h1 class="h4">{{ $provider->exists ? 'Edit AI Provider' : 'Add AI Provider' }}</h1>
<form method="POST" action="{{ $provider->exists ? route('admin.ai.providers.update',$provider) : route('admin.ai.providers.store') }}" data-single-submit>@csrf @if($provider->exists) @method('PUT')<input type="hidden" name="version" value="{{ $provider->lock_version }}">@endif
<label class="form-label" for="ai-provider">Provider</label><select id="ai-provider" name="provider_key" class="form-select mb-3" data-ai-provider-select @disabled($provider->exists)>@foreach($definitions as $key=>$definition)<option value="{{ $key }}" data-endpoint="{{ $definition['endpoint'] }}" data-name="{{ $definition['name'] }}" @selected(old('provider_key',$provider->provider_key ?? 'openai') === $key)>{{ $definition['name'] }}</option>@endforeach</select>@if($provider->exists)<input type="hidden" name="provider_key" value="{{ $provider->provider_key }}">@endif
<x-cms.field name="display_name" label="Display name" :value="$provider->display_name ?? 'OpenAI'" max="120" :required="true" />
<x-cms.field name="endpoint" label="Official API endpoint" :value="$provider->settings_json['endpoint'] ?? $definitions['openai']['endpoint']" max="255" :required="true" help="Only the selected provider's approved official endpoint is accepted. Custom endpoints require separate approval." />
<div class="mb-3">
    <label for="ai-auth-method" class="form-label">Provider authentication</label>
    <select name="auth_method" id="ai-auth-method" class="form-select" aria-describedby="ai-auth-help">
        <option value="api_key" @selected(old('auth_method', $provider->settings_json['auth_method'] ?? 'api_key') === 'api_key')>API key</option>
        @if (! $provider->exists || in_array($provider->provider_key, \App\Services\Ai\WorkloadIdentity::PROVIDERS, true))
            <option value="workload_identity" @selected(old('auth_method', $provider->settings_json['auth_method'] ?? '') === 'workload_identity')>Workload identity federation (OpenAI or Claude)</option>
        @endif
        @if (! $provider->exists || $provider->provider_key === 'anthropic')
            <option value="claude_oauth" @selected(old('auth_method', $provider->settings_json['auth_method'] ?? '') === 'claude_oauth')>Claude organization sign-in</option>
        @endif
    </select>
    <div id="ai-auth-help" class="form-text">Workload federation uses the host identity. Claude organization sign-in uses linked billing. @if ($provider->exists && in_array($provider->provider_key, \App\Services\Ai\WorkloadIdentity::PROVIDERS, true)) Host workload configuration is {{ app(\App\Services\Ai\WorkloadIdentity::class)->available($provider->provider_key) ? 'available' : 'unavailable' }}. @endif</div>
</div>
<label for="ai-api-key" class="form-label">{{ $provider->getRawOriginal('encrypted_credentials') ? 'Replace API key (leave empty to keep existing)' : 'API key' }}</label><input id="ai-api-key" type="password" name="api_key" class="form-control mb-3" autocomplete="new-password" maxlength="512"><p class="small">Credential: {{ $provider->getRawOriginal('encrypted_credentials') ? 'Configured, encrypted; never returned to the browser.' : 'Not configured' }}</p>
<label for="ai-model" class="form-label">Text model identifier</label><input id="ai-model" name="model_identifier" class="form-control mb-3" list="discovered-ai-models" value="{{ old('model_identifier',$provider->model_identifier) }}" maxlength="120"><datalist id="discovered-ai-models">@foreach($provider->settings_json['discovered_models'] ?? [] as $model)<option value="{{ $model }}">@endforeach</datalist>
<p class="small">Enter an owner-approved model from current official documentation or the refreshed model list. Discovery alone does not verify capabilities. A connection test must validate this model before generation.</p>
<x-cms.field name="model_documentation_url" label="Model documentation URL" type="url" :value="$provider->settings_json['model_documentation_url'] ?? ''" max="500" />
@foreach(['is_active'=>'Provider active','structured_output'=>'Use native JSON schema (only after checking this model supports it)'] as $name=>$label)<input type="hidden" name="{{ $name }}" value="0"><label class="form-check admin-check"><input type="checkbox" class="form-check-input" name="{{ $name }}" value="1" @checked(old($name,$name === 'is_active' ? $provider->is_active : ($provider->settings_json[$name] ?? false)))><span>{{ $label }}</span></label>@endforeach
<p class="small">When native schema is off, responses still require strict JSON and editorial validation. Perplexity native schema mode is currently unavailable in this adapter. Image generation uses isolated fixtures.</p>
<div class="row">@foreach(['daily_quota_limit'=>['Daily request limit',10,1,1000], 'timeout_seconds'=>['Request timeout (seconds)',30,5,90], 'max_output_tokens'=>['Maximum output tokens',2000,256,8000], 'daily_token_limit'=>['Daily token reservation limit',100000,1024,10000000], 'max_concurrent'=>['Maximum concurrent operations',1,1,3]] as $name=>$field)<div class="col-12 col-md-6"><x-cms.field :name="$name" :label="$field[0]" type="number" :value="$provider->{$name} ?? $provider->settings_json[$name] ?? $field[1]" :min="$field[2]" :max="$field[3]" :required="true" /></div>@endforeach</div>
<p class="small">All attempts count against the UTC daily request limit. Reservations are conservative application limits, not provider invoices; reasoning tokens may fall outside an output-token cap. Set billing limits in the provider account as well.</p>
<x-cms.field name="editorial_instructions" label="Additional editorial preferences" type="textarea" rows="4" :value="$provider->settings_json['editorial_instructions'] ?? ''" max="2000" help="The mandatory evidence, security and publication rules cannot be changed here." />
<button class="btn btn-admin-red" type="submit">Save Configuration</button></form></section>
@if($provider->exists)<section class="admin-card p-3 p-lg-4"><h2 class="h5">Model and Connection</h2><p>Status: {{ app(\App\Services\Ai\ProviderConfiguration::class)->status($provider) }} · {{ $provider->settings_json['connection']['checked_at'] ?? 'Not tested' }}</p>
<p class="small">UTC today: {{ $usage->attempts }} / {{ $provider->daily_quota_limit }} requests reserved ? {{ $usage->reserved }} / {{ $provider->settings_json['daily_token_limit'] ?? 0 }} input/output units reserved. Actual reported usage is in Generation History.</p>
<p class="small">Explicit external actions require the environment live-request gate. Connection testing can incur a small API charge when enabled. Actual model capabilities remain unverified until that test succeeds; test transport is labeled separately.</p>
@foreach(['models'=>'Refresh Models','test'=>'Test Connection','default'=>'Set Default Text Provider','disconnect'=>'Disconnect'] as $action=>$label)<form class="mb-3" method="POST" action="{{ route('admin.ai.providers.action',['provider'=>$provider,'action'=>$action]) }}" data-single-submit>@csrf<input type="hidden" name="request_token" value="{{ (string)\Illuminate\Support\Str::uuid() }}"><input type="hidden" name="version" value="{{ $provider->lock_version }}"><label class="form-check admin-check"><input class="form-check-input" name="confirm" type="checkbox" value="yes" required><span>Confirm {{ strtolower($label) }}</span></label><button class="btn btn-outline-dark" type="submit">{{ $label }}</button>
@if($action === 'test' && $provider->is_active && ($provider->getRawOriginal('encrypted_credentials') || ($provider->settings_json['auth_method'] ?? '') === 'workload_identity' || $provider->provider_key === 'local'))
    <button class="btn btn-admin-red" type="submit" formaction="{{ route('admin.ai.providers.action', ['provider' => $provider, 'action' => 'connect']) }}">{{ app(\App\Services\Ai\ProviderConfiguration::class)->ready($provider) ? 'Reconnect' : 'Connect' }}</button>
@endif
</form>@endforeach
</section>@endif
@endsection
