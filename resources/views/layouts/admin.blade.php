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
    <script defer src="{{ asset('assets/vendor/jquery/jquery.min.js') }}"></script>
    <script defer src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script defer src="{{ asset('assets/js/admin-foundation.js') }}"></script>
</head>

<body class="admin-surface">
    <header class="admin-header-bar py-3">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="fw-bold">{{ config('app.name', 'News Web Application') }} — Administration</div>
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

    <div class="container py-4">
        <div class="row g-4">
            <aside class="col-12 col-md-4 col-lg-3" aria-label="Administrative Navigation">
                <nav class="d-grid gap-2" aria-label="Administrative sections">
                    <a href="{{ route('admin.dashboard') }}"
                        class="btn-admin-nav {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
                        @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                        Overview
                    </a>
                    @can('viewAny', \App\Models\Article::class)
                    <a href="{{ route('admin.articles.index') }}" class="btn-admin-nav {{ request()->routeIs('admin.articles.*') ? 'is-active' : '' }}">News &amp; Blog</a>
                    @endcan
                    @can('categories.manage')
                    <a href="{{ route('admin.categories.index') }}" class="btn-admin-nav {{ request()->routeIs('admin.categories.*') ? 'is-active' : '' }}">Categories</a>
                    @endcan
                    @can('pages.manage')
                    <a href="{{ route('admin.pages.index') }}" class="btn-admin-nav {{ request()->routeIs('admin.pages.*') ? 'is-active' : '' }}">Pages &amp; Legal</a>
                    @endcan
                    @can('media.manage')
                    <a href="{{ route('admin.media.index') }}" class="btn-admin-nav {{ request()->routeIs('admin.media.*') ? 'is-active' : '' }}">Media Library</a>
                    @endcan
                    @can('ai.manage')
                    <a href="{{ route('admin.ai.providers.index') }}" class="btn-admin-nav {{ request()->routeIs('admin.ai.*') ? 'is-active' : '' }}">AI Engine</a>
                    <a href="{{ route('admin.research.index') }}" class="btn-admin-nav {{ request()->routeIs('admin.research.*') ? 'is-active' : '' }}">Research</a>
                    <a href="{{ route('admin.automation.index') }}" class="btn-admin-nav {{ request()->routeIs('admin.automation.*') ? 'is-active' : '' }}">Automation</a>
                    @endcan
                    @can('social.manage')
                    <a href="{{ route('admin.social.index') }}" class="btn-admin-nav {{ request()->routeIs('admin.social.*') ? 'is-active' : '' }}">Social Distribution</a>
                    @endcan
                    @can('ads.manage')
                    <a href="{{ route('admin.ads.index') }}" class="btn-admin-nav {{ request()->routeIs('admin.ads.*') ? 'is-active' : '' }}">Advertising</a>
                    @endcan
                    @can('settings.manage')
                    <p class="admin-nav-label mb-0">Website</p>
                    <a href="{{ route('admin.settings.branding') }}"
                        class="btn-admin-nav {{ request()->routeIs('admin.settings.branding') ? 'is-active' : '' }}"
                        @if (request()->routeIs('admin.settings.branding')) aria-current="page" @endif>
                        Branding
                    </a>
                    <a href="{{ route('admin.settings.navigation') }}"
                        class="btn-admin-nav {{ request()->routeIs('admin.settings.navigation*') ? 'is-active' : '' }}"
                        @if (request()->routeIs('admin.settings.navigation*')) aria-current="page" @endif>
                        Navigation
                    </a>
                    <a href="{{ route('admin.settings.homepage') }}"
                        class="btn-admin-nav {{ request()->routeIs('admin.settings.homepage*') ? 'is-active' : '' }}"
                        @if (request()->routeIs('admin.settings.homepage*')) aria-current="page" @endif>
                        Homepage
                    </a>
                    <a href="{{ route('admin.settings.footer') }}"
                        class="btn-admin-nav {{ request()->routeIs('admin.settings.footer*') ? 'is-active' : '' }}"
                        @if (request()->routeIs('admin.settings.footer*')) aria-current="page" @endif>
                        Footer
                    </a>
                    <a href="{{ route('admin.settings.seo') }}"
                        class="btn-admin-nav {{ request()->routeIs('admin.settings.seo*') ? 'is-active' : '' }}"
                        @if (request()->routeIs('admin.settings.seo*')) aria-current="page" @endif>
                        SEO
                    </a>
                    @endcan
                    <p class="admin-nav-label mb-0">Account</p>
                    <a href="{{ route('admin.password.edit') }}"
                        class="btn-admin-nav {{ request()->routeIs('admin.password.*') ? 'is-active' : '' }}"
                        @if (request()->routeIs('admin.password.*')) aria-current="page" @endif>
                        Password Security
                    </a>
                    @can('settings.manage')
                    <a href="{{ route('admin.security.permissions') }}"
                        class="btn-admin-nav {{ request()->routeIs('admin.security.permissions') ? 'is-active' : '' }}"
                        @if (request()->routeIs('admin.security.permissions')) aria-current="page" @endif>
                        Access &amp; Permissions
                    </a>
                    @endcan
                    <a href="{{ route('home') }}" class="btn-admin-nav" target="_blank" rel="noopener noreferrer">
                        Public Homepage
                    </a>
                </nav>
            </aside>

            <main class="col-12 col-md-8 col-lg-9">
                @if (session('status'))
                <div class="alert alert-light border border-dark mb-3" role="status">
                    {{ session('status') }}
                </div>
                @endif

                @if ($errors->any())
                <div class="alert alert-danger mb-3" role="alert">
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
