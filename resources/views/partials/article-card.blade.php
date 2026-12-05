@php
$variant = $variant ?? ($card['variant'] ?? 'card');
$titleTag = $titleTag ?? 'h3';
$priority = $priority ?? ! empty($card['priority']);
$mediaSizes = $mediaSizes ?? ($variant === 'featured'
    ? '(max-width: 991px) calc(100vw - 66px), (max-width: 1399px) calc((100vw - 152px) * 0.5455), 635px'
    : ($priority
        ? '(max-width: 767px) calc(100vw - 66px), (max-width: 991px) calc((100vw - 84px) / 2), (max-width: 1199px) calc((100vw - 170px) / 2), (max-width: 1699px) calc((100vw - 188px) / 3), 373px'
        : 'auto, (max-width: 767px) 100vw, 400px'));
$published = ! empty($card['published_at']) ? \Illuminate\Support\Carbon::parse($card['published_at']) : null;
@endphp
<article class="news-card @if ($variant === 'featured') news-card-featured @endif">
    @if (! empty($card['image_url']))
    <a class="news-card-media" href="{{ $card['url'] }}" aria-label="{{ $card['headline'] }}">
        <x-media.image :set="$card['image_set'] ?? []" :url="$card['image_url']" :alt="$card['image_alt'] ?? ''" :width="$card['image_width'] ?? null" :height="$card['image_height'] ?? null" :priority="$priority" :sizes="$mediaSizes" />
    </a>
    @else
    <span class="news-card-media" aria-hidden="true">
        <span class="media-placeholder @if ($variant === 'featured') media-placeholder-featured @endif" aria-hidden="true"></span>
    </span>
    @endif
    <div class="news-card-body">
        @if (! empty($card['category_name']) && ! empty($card['category_url']))
        <a class="news-card-category" href="{{ $card['category_url'] }}">{{ $card['category_name'] }}</a>
        @elseif (! empty($card['category_name']))
        <span class="news-card-category">{{ $card['category_name'] }}</span>
        @endif
        @if ($titleTag === 'h2')
        <h2 class="news-card-title"><a href="{{ $card['url'] }}">{{ $card['headline'] }}</a></h2>
        @else
        <h3 class="news-card-title"><a href="{{ $card['url'] }}">{{ $card['headline'] }}</a></h3>
        @endif
        @if (! empty($card['summary']))
        <p>{{ $card['summary'] }}</p>
        @endif
        @if (! empty($card['author']) || $published !== null)
        <p class="news-card-meta">
            @if (! empty($card['author']))
            <span>{{ $card['author'] }}</span>
            @endif
            @if ($published !== null)
            <time datetime="{{ $published->toAtomString() }}">{{ $published->timezone(config('app.timezone'))->format('M j, Y g:i A') }}</time>
            @endif
        </p>
        @endif
    </div>
</article>
