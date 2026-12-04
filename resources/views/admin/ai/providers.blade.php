@extends('layouts.admin')
@section('title','AI Providers — '.config('app.name'))
@section('content')
@include('admin.ai.nav')
<section class="admin-card p-3 p-lg-4"><div class="d-flex flex-wrap justify-content-between gap-2"><h1 class="h4">AI Providers</h1><a class="btn btn-admin-red" href="{{ route('admin.ai.providers.create') }}">Add Provider</a></div>
<p class="small mt-3">{{ $testOnly ? 'ISOLATED TEST TRANSPORT — responses are synthetic, never live verification.' : (config('ai.live_requests_enabled') ? 'Live requests are enabled for explicit confirmed actions.' : 'Live API requests are disabled. Configuration can be saved without making a request.') }} No model is enabled automatically. Fallback and automatic retries are disabled.</p>
<div class="admin-table-wrap" tabindex="0" role="region" aria-label="AI providers"><table class="table admin-ai-table"><thead><tr><th scope="col">Provider / Model</th><th scope="col">Credential / State</th><th scope="col">Connection</th><th scope="col">Actions</th></tr></thead><tbody>
@forelse($providers as $provider)<tr><td>{{ $provider->display_name }}<br><small>{{ $provider->provider_key }} · {{ $provider->model_identifier ?: 'No model selected' }}</small>@if((int)$defaultId === $provider->id)<br>Default text provider @endif</td><td>{{ $provider->getRawOriginal('encrypted_credentials') ? 'Configured (encrypted)' : 'Not configured' }}<br>{{ $provider->is_active ? 'Active' : 'Disabled' }}</td><td>{{ $provider->settings_json['connection']['status'] ?? 'NOT TESTED' }}<br><small>{{ $provider->settings_json['connection']['checked_at'] ?? 'Not tested' }}</small></td><td><a class="btn btn-outline-dark" href="{{ route('admin.ai.providers.edit',$provider) }}">Edit Provider</a></td></tr>@empty<tr><td colspan="4">No providers configured. Add an approved provider to begin.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
