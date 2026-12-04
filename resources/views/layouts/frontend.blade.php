@extends('layouts.foundation')

@push('meta')
@php
$meta = isset($meta) && is_array($meta) ? $meta : [];
$publicSite = isset($publicSite) && is_array($publicSite) ? $publicSite : [];
@endphp
@if (! empty($meta['description']))
<meta name="description" content="{{ $meta['description'] }}">
@endif
@if (! empty($meta['canonical']))
<link rel="canonical" href="{{ $meta['canonical'] }}">
@endif
@if (! empty($meta['robots']))
<meta name="robots" content="{{ $meta['robots'] }}">
@endif
<meta property="og:title" content="{{ $meta['og_title'] ?: ($meta['title'] ?? config('app.name')) }}">
@if (! empty($meta['og_description'] ?: ($meta['description'] ?? null)))
<meta property="og:description" content="{{ $meta['og_description'] ?: $meta['description'] }}">
@endif
<meta property="og:type" content="{{ $meta['og_type'] ?? 'website' }}">
@if (! empty($meta['canonical']))
<meta property="og:url" content="{{ $meta['canonical'] }}">
@endif
@if (! empty($meta['image']))
<meta property="og:image" content="{{ $meta['image'] }}">
@endif
@if (! empty($publicSite['favicon_url']))
<link rel="icon" href="{{ $publicSite['favicon_url'] }}">
@endif
@endpush

@section('content')
<a class="skip-link" href="#main">Skip to content</a>
<div class="site-canvas">
    <div class="site-shell">
        @include('partials.header')
        <x-ad-slot placement="header_banner" />
        <main id="main">
            @if (! empty($isPreview))<p class="alert alert-light border m-3" role="status">Private preview of the saved revision. This content has not been published.</p>@endif
            @yield('main')
        </main>
        @include('partials.footer')
    </div>
</div>
@endsection
