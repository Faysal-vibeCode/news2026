@extends('layouts.frontend')

@section('title', $meta['title'] ?? config('app.name'))

@section('main')
@include('partials.category-pills')
<section class="page-section">
    <h1>{{ $categoryName }}</h1>
    @if (! empty($categoryDescription))
    <p>{{ $categoryDescription }}</p>
    @endif
    @if (count($cards) > 0)
    <div class="card-grid">
        @foreach ($cards as $card)
        @include('partials.article-card', ['card' => $card, 'titleTag' => 'h2', 'priority' => $loop->first])
        @endforeach
    </div>
    @if ($articles->hasPages())
    {{ $articles->links('pagination::bootstrap-5') }}
    @endif
    @else
    <p class="empty-state">No published articles are in this category.</p>
    @endif
</section>
@endsection
