@extends('layouts.admin')

@section('title', 'Access & Permissions — ' . config('app.name', 'News Web Application'))

@section('content')
<div class="admin-card p-4">
    <h1 class="h4 fw-bold mb-2">Authorization &amp; RBAC Overview</h1>
    <p class="small text-secondary mb-4">
        Review account access, registered permissions and configured languages.
    </p>

    <h2 class="h6 fw-bold mb-2">Database Roles</h2>
    <div class="mb-4">
        @foreach ($roles as $role)
            <div class="admin-list-row d-flex flex-wrap justify-content-between gap-2">
                <div>
                    <strong>{{ $role->name }}</strong>
                    <span class="small text-secondary">({{ $role->key }})</span>
                </div>
                <div class="small">
                    {{ $role->permissions->pluck('key')->implode(', ') ?: 'No default permissions (D09 pending)' }}
                </div>
            </div>
        @endforeach
    </div>

    <h2 class="h6 fw-bold mb-2">Registered Permission Keys</h2>
    <div>
        @foreach ($permissions as $permission)
            <div class="admin-list-row d-flex flex-wrap justify-content-between gap-2">
                <code>{{ $permission->key }}</code>
                <span class="small text-secondary">{{ $permission->group }}</span>
            </div>
        @endforeach
    </div>

    @if ($accounts !== null)
        <h2 class="h6 fw-bold mt-4 mb-2">Accounts</h2>
        @foreach ($accounts as $account)
            <div class="admin-list-row d-flex flex-wrap justify-content-between gap-2">
                <strong>{{ $account->name }}</strong>
                <span>{{ $account->roles->pluck('name')->implode(', ') ?: 'No roles assigned' }}</span>
                <span>{{ $account->isActive() ? 'Active' : 'Disabled' }}</span>
            </div>
        @endforeach
        {{ $accounts->links() }}
    @endif

    <h2 class="h6 fw-bold mt-4 mb-2">Languages</h2>
    @foreach ($locales as $locale)
        <div class="admin-list-row d-flex flex-wrap justify-content-between gap-2">
            <strong><span lang="{{ $locale->code }}">{{ $locale->native_name }}</span> ({{ $locale->code }})</strong>
            <span>{{ $locale->is_active ? 'Visible' : 'Hidden' }}{{ $locale->is_default ? ' · Default' : '' }}</span>
        </div>
    @endforeach
</div>
@endsection
