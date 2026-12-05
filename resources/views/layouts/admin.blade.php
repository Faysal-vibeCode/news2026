<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Administration — ' . config('app.name', 'News Web Application'))</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin-foundation.css') }}">
    @stack('styles')
    <script defer src="{{ asset('assets/vendor/jquery/jquery.min.js') }}"></script>
    <script defer src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script defer src="{{ asset('assets/js/admin-foundation.js') }}"></script>
</head>

<body class="admin-surface @hasSection('compactWorkspace') news-editor-surface @endif">
    <a class="admin-skip-link" href="#main">Skip to content</a>
    <header class="admin-header-bar py-3">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                @hasSection('compactWorkspace')
                <a class="fw-bold text-white" href="{{ route('admin.dashboard') }}">Administration</a>
                @else
                <div class="fw-bold">{{ config('app.name', 'News Web Application') }} — Administration</div>
                @endif
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="small">{{ auth()->user()?->email }}</span>
                    <form method="POST" action="{{ route('admin.logout') }}" class="m-0" data-single-submit>
                        @csrf
                        <button type="submit" class="btn btn-sm btn-admin-red" data-loading-text="Signing out...">
                            Sign Out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <div class="@hasSection('compactWorkspace') news-editor-shell @else container py-4 @endif">
        <div class="row g-4">
            @sectionMissing('compactWorkspace')
            <aside class="col-12 col-md-4 col-lg-3" aria-label="Administrative Navigation">
                <nav class="d-grid gap-2" aria-label="Administrative sections">
                    <a href="{{ route('admin.dashboard') }}"
                        class="btn-admin-nav {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
                        @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                        Overview
                    </a>
                    @include('admin.navigation')
                </nav>
            </aside>
            @endif

            <main id="main" tabindex="-1" class="@hasSection('compactWorkspace') col-12 @else col-12 col-md-8 col-lg-9 @endif">
                @if (session('status'))
                <div class="alert alert-light border border-dark mb-3" role="status">
                    {{ session('status') }}
                </div>
                @endif

                @if ($errors->any())
                <div class="alert alert-danger mb-3" role="alert" tabindex="-1" data-form-errors>
                    <p class="mb-2">The form could not be saved.</p>
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
    @can('media.manage')
    <div class="modal fade" id="media-picker-modal" tabindex="-1" aria-labelledby="media-picker-title" aria-hidden="true" data-picker-url="{{ route('admin.media.index') }}">
        <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="media-picker-title">Select Media</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cancel media selection"></button></div><div class="modal-body p-0"><iframe title="Media library selection" class="admin-picker-frame" src="about:blank"></iframe></div></div></div>
    </div>
    @endcan
</body>

</html>
