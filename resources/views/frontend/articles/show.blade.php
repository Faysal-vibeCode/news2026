@extends('layouts.frontend')

@section('title', $meta['title'] ?? config('app.name'))

@section('main')
@php
$published = ! empty($article['published_at']) ? \Illuminate\Support\Carbon::parse($article['published_at']) : null;
$corrected = ! empty($article['corrected_at']) ? \Illuminate\Support\Carbon::parse($article['corrected_at']) : null;
@endphp
<article class="article-layout">
    @if (! empty($article['category_name']) && ! empty($article['category_url']))
    <p><a class="news-card-category" href="{{ $article['category_url'] }}">{{ $article['category_name'] }}</a></p>
    @endif
    <h1>{{ $article['headline'] }}</h1>
    @if (! empty($article['summary']))
    <p>{{ $article['summary'] }}</p>
    @endif
    @if (! empty($article['author']) || $published !== null)
    <p class="news-card-meta">
        @if (! empty($article['author']))
        <span>{{ $article['author'] }}</span>
        @endif
        @if ($published !== null)
        <time datetime="{{ $published->toAtomString() }}">{{ $published->timezone(config('app.timezone'))->locale(app()->getLocale())->translatedFormat('M j, Y g:i A') }}</time>
        @endif
    </p>
    @endif
    @if ($corrected !== null)
    <p>{{ __('interface.corrected') }} <time datetime="{{ $corrected->toAtomString() }}">{{ $corrected->timezone(config('app.timezone'))->locale(app()->getLocale())->translatedFormat('M j, Y g:i A') }}</time>@if (! empty($article['correction_reason'])): {{ $article['correction_reason'] }}@endif</p>
    @endif
    @if (! empty($article['ai_disclosure']))
    <p>{{ $article['ai_disclosure'] }}</p>
    @endif
    @if (! empty($article['image_url']))
    <figure class="article-hero-image">
        <x-media.image :set="$article['image_set'] ?? []" :url="$article['image_url']" :alt="$article['image_alt'] ?? ''" :width="$article['image_width'] ?? null" :height="$article['image_height'] ?? null" :priority="true" sizes="(max-width: 891px) calc(100vw - 64px), (max-width: 991px) 828px, 780px" />
        @if (! empty($article['caption']) || ! empty($article['attribution']))
        <figcaption>
            {{ $article['caption'] ?? '' }}
            @if (! empty($article['attribution']))
            <span>{{ $article['attribution'] }}</span>
            @endif
        </figcaption>
        @endif
    </figure>
    @endif
    @if (! empty($article['body_html']))
    @php
        $inlineUnits = app(\App\Services\Advertising\AdDelivery::class)->forRequest(request())['in_content_banner'] ?? [];
        $inlineParts = $inlineUnits !== [] ? app(\App\Services\Advertising\AdEditorialReview::class)->inlineParts($article['body_html']) : null;
    @endphp
    @if ($inlineParts !== null)
    <div class="article-body">
        {!! $inlineParts[0] !!}
        <x-ad-slot placement="in_content_banner" :units="$inlineUnits" />
        {!! $inlineParts[1] !!}
    </div>
    @else
    <div class="article-body">{!! $article['body_html'] !!}</div>
    @endif
    @endif
    @if (! empty($article['sources']))
    <h2>{{ __('interface.sources') }}</h2>
    <ul>
        @foreach ($article['sources'] as $source)
        <li>
            @if (! empty($source['url']) && str_starts_with($source['url'], 'http'))
            <a href="{{ $source['url'] }}" rel="noopener noreferrer" target="_blank">{{ $source['publisher'] }}</a>
            @elseif (! empty($source['url']))
            <a href="{{ $source['url'] }}">{{ $source['publisher'] }}</a>
            @else
            {{ $source['publisher'] }}
            @endif
        </li>
        @endforeach
    </ul>
    @endif
    @if (empty($isPreview) && ! empty($article['json_ld']))
    <script type="application/ld+json" @if ($nonce = request()->attributes->get('advertising.csp_nonce')) nonce="{{ $nonce }}" @endif>{!! $article['json_ld'] !!}</script>
    @endif
    @if (empty($isPreview) && ! empty($article['breadcrumb_ld']))
    <script type="application/ld+json" @if ($nonce = request()->attributes->get('advertising.csp_nonce')) nonce="{{ $nonce }}" @endif>{!! $article['breadcrumb_ld'] !!}</script>
    @endif
</article>
@if (count($related) > 0)
<section class="page-section">
    <h2>{{ __('interface.related') }}</h2>
    <div class="card-grid">
        @foreach ($related as $card)
        @include('partials.article-card', ['card' => $card])
        @endforeach
    </div>
</section>
@endif
@endsection
