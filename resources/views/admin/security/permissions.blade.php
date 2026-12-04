@extends('layouts.admin')

@section('title', 'Access & Permissions — ' . config('app.name', 'News Web Application'))

@section('content')
<div class="admin-card p-4">
    <h1 class="h4 fw-bold mb-2">Authorization &amp; RBAC Overview</h1>
    <p class="small text-secondary mb-4">
        Read-only Phase 04 RBAC status. Non-owner role permission splits (`admin`, `editor`) remain pending owner `D09` authorization.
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
</div>
@endsection
