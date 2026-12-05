<!DOCTYPE html>
<html lang="{{ $publicLocale ?? str_replace('_', '-', app()->getLocale()) }}" dir="{{ $publicDirection ?? 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @stack('meta')
    <title>@yield('title', config('app.name', 'News Web Application'))</title>
    @php($assetVersions = config('asset_versions'))
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css').'?v='.$assetVersions['vendor/bootstrap/bootstrap.min.css'] }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css').'?v='.$assetVersions['css/app.css'] }}">
    @stack('styles')
    @php($adCspNonce = request()->attributes->get('advertising.csp_nonce'))
    <script defer @if ($adCspNonce) nonce="{{ $adCspNonce }}" @endif src="{{ asset('assets/vendor/jquery/jquery.min.js').'?v='.$assetVersions['vendor/jquery/jquery.min.js'] }}"></script>
    <script defer @if ($adCspNonce) nonce="{{ $adCspNonce }}" @endif src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js').'?v='.$assetVersions['vendor/bootstrap/bootstrap.bundle.min.js'] }}"></script>
    <script defer @if ($adCspNonce) nonce="{{ $adCspNonce }}" @endif src="{{ asset('assets/js/app.js').'?v='.$assetVersions['js/app.js'] }}"></script>
    @stack('scripts')
</head>
<body>
    @yield('content')
</body>
</html>
