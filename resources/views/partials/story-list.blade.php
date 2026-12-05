<ul class="story-list">
    @foreach ($storyCards as $card)
    <li>
        <a href="{{ $card['url'] }}">
            @if (! empty($card['image_url']))
            <x-media.image image-class="story-avatar" :set="$card['image_set'] ?? []" :url="$card['image_url']" :alt="$card['image_alt'] ?? ''" :width="96" :height="96" :priority="! empty($card['priority'])" sizes="96px" />
            @else
            <span class="story-avatar story-avatar-empty" aria-hidden="true"></span>
            @endif
            <span>{{ $card['headline'] }}</span>
        </a>
    </li>
    @endforeach
</ul>
