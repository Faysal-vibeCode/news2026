<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', config('app.name'))</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    <script defer src="{{ asset('assets/vendor/jquery/jquery.min.js') }}"></script>
    <script defer src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script defer src="{{ asset('assets/js/app.js') }}"></script>
</head>

<body>
    <div class="site-canvas">
        <div class="site-shell error-shell">
            <main id="main">
                <p class="site-footer-name">{{ config('app.name') }}</p>
                <h1>@yield('heading')</h1>
                <p>@yield('message')</p>
                <p><a href="{{ \App\Support\PublicUrl::route('home') }}">{{ __('interface.home') }}</a></p>
            </main>
        </div>
    </div>
</body>

</html>
