@extends('layouts.frontend')

@section('title', $meta['title'] ?? config('app.name'))

@section('main')
@include('partials.category-pills')
<section class="page-section">
    <h1>{{ $heading ?? 'Search' }}</h1>
    @if (! empty($introHtml))<div class="page-body">{!! $introHtml !!}</div>@endif
    @include('partials.search-form', [
    'label' => __('interface.search'),
    'placeholder' => $searchPlaceholder ?? __('interface.search'),
    'button' => __('interface.search'),
    'query' => $query ?? '',
    'inputId' => 'search-page-query',
    ])
    @if (isset($errors) && $errors->any())
    <div role="alert">
        @foreach ($errors->all() as $error)
        <p>{{ $error }}</p>
        @endforeach
    </div>
    @endif
    @if (! empty($notice))
    <p class="empty-state">{{ $notice }}</p>
    @endif
    @if (count($cards ?? []) > 0)
    <div class="card-grid">
        @foreach ($cards as $card)
        @include('partials.article-card', ['card' => $card, 'titleTag' => 'h2', 'priority' => $loop->first])
        @endforeach
    </div>
    @if ($articles !== null && $articles->hasPages())
    {{ $articles->links('pagination::bootstrap-5') }}
    @endif
    @endif
</section>
@endsection
