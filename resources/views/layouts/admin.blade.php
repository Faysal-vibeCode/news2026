<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Administration — '.config('app.name'))</title>
    @php
        $assetVersions = config('asset_versions');
    @endphp
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css').'?v='.$assetVersions['vendor/bootstrap/bootstrap.min.css'] }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/fontawesome/css/all.min.css').'?v='.$assetVersions['vendor/fontawesome/css/all.min.css'] }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin-foundation.css').'?v='.$assetVersions['css/admin-foundation.css'] }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin-workspace.css').'?v='.$assetVersions['css/admin-workspace.css'] }}">
    @stack('styles')
    <script defer src="{{ asset('assets/vendor/jquery/jquery.min.js') }}"></script>
    <script defer src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script defer src="{{ asset('assets/js/admin-foundation.js') }}"></script>
</head>
<body class="admin-surface @hasSection('compactWorkspace') news-editor-surface @endif">
    @php
        $account = request()->user()->loadMissing('roles');
        $identity = app(\App\Services\SiteConfigurationService::class)->getOperationalSettings(['site.brand_name', 'admin.workspace_icon']);
        $brand = ($identity['site.brand_name'] ?? null) ?: config('app.name');
        $icon = \App\Support\WorkspaceIcon::parse($identity['admin.workspace_icon'] ?? null);
    @endphp
    <a class="admin-skip-link" href="#main">Skip to content</a>
    <div class="workspace-shell">
        <aside class="workspace-sidebar" aria-label="Administrative navigation">
            <div class="workspace-brand-line">
                <a class="workspace-brand" href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    @if ($icon)<i class="{{ $icon }}" aria-hidden="true"></i>@endif
                    {{ $brand }}
                </a>
                <button class="workspace-menu-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#workspace-menu" aria-controls="workspace-menu" aria-expanded="false" aria-label="Toggle menu"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
            </div>
            <p class="workspace-brand-note">AI-assisted news can contain mistakes.</p>
            <div class="collapse workspace-menu" id="workspace-menu">@include('admin.navigation')</div>
        </aside>

        <div class="workspace-main">
            <header class="workspace-header">
                <p class="workspace-page-name">@yield('workspaceTitle', 'Dashboard')</p>
                <form method="GET" action="{{ route('admin.search') }}" role="search" class="workspace-search">
                    <button type="submit" aria-label="Search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
                    <label class="visually-hidden" for="workspace-search-query">Search dashboard</label>
                    <input id="workspace-search-query" name="q" type="search" maxlength="120" value="{{ request()->routeIs('admin.search') ? request()->string('q') : '' }}" placeholder="Search here" required>
                </form>
                <a class="workspace-profile" href="{{ route('admin.password.edit') }}">
                    <span class="workspace-profile-text">
                        <strong>{{ $account->name }}</strong>
                        <small><i class="fa-solid fa-user-shield" aria-hidden="true"></i> {{ $account->roles->pluck('name')->implode(', ') ?: 'Account' }}</small>
                    </span>
                    <span class="workspace-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($account->name, 0, 2)) }}</span>
                </a>
            </header>

            <main id="main" tabindex="-1" class="workspace-content @hasSection('compactWorkspace') news-editor-shell @endif">
                @if (session('status'))
                    <div class="alert alert-light border border-dark mb-3" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger mb-3" role="alert" tabindex="-1" data-form-errors>
                        <p class="mb-2">The form could not be saved.</p>
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    @can('media.manage')
    <div class="modal fade" id="media-picker-modal" tabindex="-1" aria-labelledby="media-picker-title" aria-hidden="true" data-picker-url="{{ route('admin.media.picker') }}">
        <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="media-picker-title">Select Image</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cancel image selection"></button></div><div class="modal-body p-0"><iframe title="Image selection" class="admin-picker-frame" src="about:blank"></iframe></div></div></div>
    </div>
    @endcan
</body>
</html>
