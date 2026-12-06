@extends('layouts.foundation')

@push('meta')
@php
$meta = isset($meta) && is_array($meta) ? $meta : [];
$publicSite = isset($publicSite) && is_array($publicSite) ? $publicSite : [];
$workspaceSchema = null;
if (empty($isPreview)) {
    [$meta, $workspaceSchema] = \App\Support\WorkspaceSeo::apply(request(), $meta, $publicSite['settings'] ?? []);
}
$adControls = request()->attributes->get('advertising.settings', \App\Services\Advertising\AdSettings::DEFAULTS);
$adSettings = app(\App\Services\Advertising\AdSettings::class);
$socialTitle = ($meta['og_title'] ?? null) ?: ($meta['title'] ?? config('app.name'));
$socialDescription = ($meta['og_description'] ?? null) ?: ($meta['description'] ?? null);
@endphp
@if (request()->routeIs('home') && $adControls['verification_authorized'] === true && $adSettings->permitted('site_verification') && ($verificationPublisher = $adSettings->publisher($adControls)))
<meta name="google-adsense-account" content="{{ $verificationPublisher }}">
@endif
@if (! empty($meta['description']))
<meta name="description" content="{{ $meta['description'] }}">
@endif
@if (! empty($meta['canonical']))
<link rel="canonical" href="{{ $meta['canonical'] }}">
@endif
@foreach (($alternates ?? []) as $language => $url)
<link rel="alternate" hreflang="{{ $language }}" href="{{ $url }}">
@endforeach
@if (! empty($meta['robots']))
<meta name="robots" content="{{ $meta['robots'] }}">
@endif
<meta property="og:title" content="{{ $socialTitle }}">
@if ($socialDescription)
<meta property="og:description" content="{{ $socialDescription }}">
<meta name="twitter:description" content="{{ $socialDescription }}">
@endif
<meta property="og:type" content="{{ $meta['og_type'] ?? 'website' }}">
@if (! empty($meta['canonical']))
<meta property="og:url" content="{{ $meta['canonical'] }}">
@endif
@if (! empty($meta['image']))
<meta property="og:image" content="{{ $meta['image'] }}">
<meta name="twitter:image" content="{{ $meta['image'] }}">
@if (! empty($meta['image_alt']))
<meta property="og:image:alt" content="{{ $meta['image_alt'] }}">
<meta name="twitter:image:alt" content="{{ $meta['image_alt'] }}">
@endif
@endif
<meta name="twitter:card" content="{{ empty($meta['image']) ? 'summary' : 'summary_large_image' }}">
<meta name="twitter:title" content="{{ $socialTitle }}">
@if (\App\Support\PublicUrl::origin() !== null && empty($isPreview))
<link rel="alternate" type="application/rss+xml" href="{{ \App\Support\PublicUrl::route('seo.feed') }}" title="{{ $publicSite['brand'] ?? config('app.name') }}">
@endif
@if ($workspaceSchema)
<script type="application/ld+json" @if ($nonce = request()->attributes->get('advertising.csp_nonce')) nonce="{{ $nonce }}" @endif>{!! $workspaceSchema !!}</script>
@endif
@if (! empty($publicSite['favicon_url']))
<link rel="icon" href="{{ $publicSite['favicon_url'] }}">
@endif
@endpush

@if (app(\App\Services\Advertising\AdDelivery::class)->forRequest(request()) !== [])
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/advertising.css') }}">
@endpush
@push('scripts')
@php
    $nonce = request()->attributes->get('advertising.csp_nonce');
@endphp
@if (request()->attributes->get('advertising.adsense_consent_fixture') === true)
<script defer nonce="{{ $nonce }}" src="/__adsense_consent_fixture.js"></script>
@endif
<script defer @if ($nonce) nonce="{{ $nonce }}" @endif src="{{ asset('assets/js/advertising.js') }}"></script>
@endpush
@endif

@section('content')
@php
    $advertisements = app(\App\Services\Advertising\AdDelivery::class)->forRequest(request());
    $hasRails = isset($advertisements['left_sidebar_banner']) || isset($advertisements['right_sidebar_banner']);
@endphp
<a class="skip-link" href="#main">{{ __('interface.skip') }}</a>
<div class="site-canvas">
    <div class="site-shell">
        @include('partials.header')
        <x-ad-slot placement="header_banner" :units="$advertisements['header_banner'] ?? []" />
        @if ($hasRails)
        <div class="ad-rails">
            <x-ad-slot placement="left_sidebar_banner" :units="$advertisements['left_sidebar_banner'] ?? []" />
        @endif
        <main id="main" tabindex="-1">
            @if (! empty($isPreview))<p class="alert alert-light border m-3" role="status">Private preview of the saved revision. This content has not been published.</p>@endif
            @yield('main')
        </main>
        @if ($hasRails)
            <x-ad-slot placement="right_sidebar_banner" :units="$advertisements['right_sidebar_banner'] ?? []" />
        </div>
        @endif
        <x-ad-slot placement="footer_banner" :units="$advertisements['footer_banner'] ?? []" />
        @include('partials.footer')
    </div>
</div>
@endsection
