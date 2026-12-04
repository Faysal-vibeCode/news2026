@extends('layouts.frontend')

@section('title', $meta['title'] ?? config('app.name'))

@section('main')
@php
$sections = is_array($chrome['sections'] ?? null) ? $chrome['sections'] : [];
$brand = is_string(($publicSite['brand'] ?? null)) && $publicSite['brand'] !== '' ? $publicSite['brand'] : config('app.name');
$label = function (string $key, string $fallback) use ($sections): string {
$section = is_array($sections[$key] ?? null) ? $sections[$key] : [];
$title = is_string($section['title'] ?? null) && $section['title'] !== '' ? $section['title'] : null;
$heading = is_string($section['heading'] ?? null) && $section['heading'] !== '' ? $section['heading'] : null;

return $title ?? $heading ?? $fallback;
};
@endphp

@if ($sections['hero']['visible'] ?? false)
<section class="hero" data-section="hero">
    <h1>{{ $sections['hero']['heading'] ?: $brand }}</h1>
    @if (! empty($sections['hero']['supporting_text']))
    <p>{{ $sections['hero']['supporting_text'] }}</p>
    @endif
    @include('partials.search-form', [
    'label' => $chrome['search_label'] ?? 'Search',
    'placeholder' => $chrome['search_placeholder'] ?? 'Search',
    'button' => $chrome['search_button'] ?? 'Search',
    'inputId' => 'hero-search',
    ])
</section>
@else
<h1 class="visually-hidden">{{ $brand }}</h1>
@endif

@if ($showCategoryPills ?? false)
<div data-section="categories">
    @include('partials.category-pills')
</div>
@endif

@if ($sections['stories']['visible'] ?? false)
<section class="home-section" data-section="stories">
    <div class="section-head">
        <h2>{{ $label('stories', 'Stories') }}</h2>
        <a href="{{ route('stories.index') }}">{{ $sections['stories']['see_all'] ?: 'See All' }} <span aria-hidden="true">→</span></a>
    </div>
    @if (count($storyCards) > 0)
    @include('partials.story-list')
    @else
    <p class="empty-state">No stories are published.</p>
    @endif
</section>
@endif

@if ($sections['news']['visible'] ?? false)
<section class="home-section" data-section="news">
    <h2>{{ $label('news', 'News') }}</h2>
    @if (! empty($featured))
    @include('partials.article-card', ['card' => $featured, 'variant' => 'featured'])
    @else
    <p class="empty-state">No featured article is published.</p>
    @endif
</section>
@endif

@if ($sections['latest-news']['visible'] ?? false)
<section class="home-section" data-section="latest-news">
    <div class="section-head">
        <h2>{{ $label('latest-news', 'Latest News') }}</h2>
        @if (! empty($sections['latest-news']['see_all']))
        <a href="{{ route('latest-news.index') }}">{{ $sections['latest-news']['see_all'] }}</a>
        @endif
    </div>
    @if (count($latestCards) > 0)
    <div class="card-grid">
        @foreach ($latestCards as $card)
        @include('partials.article-card', ['card' => $card])
        @endforeach
    </div>
    @else
    <p class="empty-state">No articles are published.</p>
    @endif
</section>
@endif

@if ($sections['all-news']['visible'] ?? false)
<section class="home-section" data-section="all-news">
    <h2>{{ $label('all-news', 'All News') }}</h2>
    @if (count($groups) > 0)
    @foreach ($groups as $group)
    <div class="all-news-group">
        <div class="all-news-group-head">
            <h3><a href="{{ $group['url'] }}">{{ $group['name'] }}</a></h3>
            <a class="see-all" href="{{ $group['url'] }}">{{ $sections['all-news']['see_all'] ?: 'See All' }} <span aria-hidden="true">→</span></a>
        </div>
        <ul class="all-news-rows">
            @foreach ($group['cards'] as $card)
            <li>
                <a href="{{ $card['url'] }}">{{ $card['headline'] }}</a>
                @if (! empty($card['published_at']))
                <time datetime="{{ \Illuminate\Support\Carbon::parse($card['published_at'])->toAtomString() }}">{{ \Illuminate\Support\Carbon::parse($card['published_at'])->timezone(config('app.timezone'))->format('M j, Y') }}</time>
                @endif
            </li>
            @endforeach
        </ul>
    </div>
    @endforeach
    @else
    <p class="empty-state">No published articles are available.</p>
    @endif
</section>
@endif
@endsection