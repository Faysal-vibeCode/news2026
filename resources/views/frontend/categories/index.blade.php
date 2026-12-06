@extends('layouts.frontend')

@section('title', $meta['title'] ?? $title)

@section('main')
<section class="page-section">
    <h1>{{ $title }}</h1>
    @if ($categories->isNotEmpty())
    <ul class="card-grid list-unstyled">
        @foreach ($categories as $category)
        @php($translation = $category->translations->first())
        <li class="all-news-group p-3">
            <h2 class="h5 mb-0 text-break">
                <a href="{{ \App\Support\PublicUrl::route('category.show', ['slug' => $translation?->slug ?? $category->slug]) }}">{{ $translation?->name ?? $category->default_name }}</a>
            </h2>
            @if (filled($translation?->description))
            <p class="mt-2 mb-0 text-break">{{ $translation->description }}</p>
            @endif
        </li>
        @endforeach
    </ul>
    @else
    <p class="empty-state">{{ __('categories.empty') }}</p>
    @endif
</section>
@endsection
