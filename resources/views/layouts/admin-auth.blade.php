<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Sign In — ' . config('app.name', 'News Web Application'))</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin-foundation.css') }}">
    <script defer src="{{ asset('assets/vendor/jquery/jquery.min.js') }}"></script>
    <script defer src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script defer src="{{ asset('assets/js/admin-foundation.js') }}"></script>
</head>

<body class="admin-surface d-flex flex-column justify-content-between">
    <a class="admin-skip-link" href="#main">Skip to content</a>
    <header class="admin-header-bar py-3">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-bold">{{ config('app.name', 'News Web Application') }} — Admin</span>
                <a href="{{ route('home') }}" class="btn btn-sm btn-outline-light">Public Site</a>
            </div>
        </div>
    </header>

    <main id="main" tabindex="-1" class="container py-5 my-auto">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5">
                @yield('content')
            </div>
        </div>
    </main>

    <footer class="py-3 bg-white border-top text-center small text-secondary">
        <div class="container">
            Administrative sign-in. Authorized personnel only.
        </div>
    </footer>
</body>

</html>
