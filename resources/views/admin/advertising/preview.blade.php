@extends('layouts.admin')
@section('title', 'Advertisement preview')
@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">Advertisement preview</h1>
    @include('admin.advertising.nav')
    <h2 class="h5">{{ $ad->name ?? 'Legacy configuration' }}</h2>
    <p>Saved configuration preview. Provider code appears as text.</p>
    @if ($snippet)
        <pre class="border rounded bg-light p-3">{{ $snippet }}</pre>
    @elseif ($creative)
        <div class="border rounded bg-light p-3 text-center">
            <p class="small">Sponsored by {{ $ad->safe_config_json['sponsor'] ?? '' }}</p>
            @if ($image)
                <img src="{{ $image }}" width="{{ $creative->width }}" height="{{ $creative->height }}" class="img-fluid" alt="{{ $creative->alt_text }}">
            @else
                <p class="mb-0">{{ $creative->original_filename }} ({{ $creative->width }} × {{ $creative->height }})</p>
            @endif
        </div>
    @else
        <p>Creative or responsive unit configuration unavailable.</p>
    @endif
    @unless ($ad->archived_at)
        <a class="btn btn-outline-dark mt-3" href="{{ route('admin.ads.edit', $ad) }}">Edit advertisement</a>
    @endunless
</section>
@endsection
