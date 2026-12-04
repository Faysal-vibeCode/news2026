@php
$variant = $variant ?? ($card['variant'] ?? 'card');
$titleTag = $titleTag ?? 'h3';
$priority = ! empty($card['priority']);
$published = ! empty($card['published_at']) ? \Illuminate\Support\Carbon::parse($card['published_at']) : null;
@endphp
<article class="news-card @if ($variant === 'featured') news-card-featured @endif">
    <a class="news-card-media" href="{{ $card['url'] }}">
        @if (! empty($card['image_url']))
        <x-media.image :set="$card['image_set'] ?? []" :url="$card['image_url']" :alt="$card['image_alt'] ?? ''" :width="$card['image_width'] ?? null" :height="$card['image_height'] ?? null" :priority="$priority" :sizes="$variant === 'featured' ? '(max-width: 767px) 100vw, 635px' : '(max-width: 767px) 100vw, 400px'" />
        @else
        <span class="media-placeholder @if ($variant === 'featured') media-placeholder-featured @endif" aria-hidden="true"></span>
        @endif
    </a>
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
