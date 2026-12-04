@props(['placement', 'units' => []])
@if ($units !== [])
@php
    $labels = app()->getLocale() === 'bn'
        ? ['ad' => 'বিজ্ঞাপন', 'sponsor' => 'স্পনসর', 'fixture' => 'বিজ্ঞাপন পরীক্ষার নমুনা']
        : ['ad' => 'Advertisement', 'sponsor' => 'Sponsored by', 'fixture' => 'Isolated advertisement fixture'];
    $options = collect($units)->groupBy('id', preserveKeys: true);
@endphp
<aside class="ad-slot ad-slot-{{ $placement }}" aria-label="{{ $labels['ad'] }}" data-ad-slot data-ad-devices="{{ implode(' ', array_keys($units)) }}">
    @foreach ($options as $versions)
        @php($unit = $versions->first())
        <template data-ad-template data-ad-devices="{{ $versions->keys()->implode(' ') }}" data-ad-end="{{ $unit['end'] }}">
            @if (! empty($unit['google']))
                @if ($unit['fixture'])<p class="ad-fixture">{{ $labels['fixture'] }}</p>@endif
                <ins class="adsbygoogle" style="display:block"
                     data-ad-client="{{ $unit['publisher'] }}" data-ad-slot="{{ $unit['unit'] }}"
                     data-ad-format="auto" data-full-width-responsive="true"
                     data-google-script="{{ $unit['script'] }}" @if ($unit['fixture']) data-google-fixture @endif></ins>
            @elseif ($unit['fixture'])
                <div class="ad-fixture">{{ $labels['fixture'] }}</div>
            @else
                <p>{{ $labels['sponsor'] }} {{ $unit['sponsor'] }}</p>
                <a href="{{ $unit['destination'] }}" rel="sponsored noopener noreferrer" referrerpolicy="no-referrer">
                    <img src="{{ $unit['url'] }}" alt="{{ $unit['alt'] }}" width="{{ $unit['width'] }}" height="{{ $unit['height'] }}" decoding="async" loading="lazy" referrerpolicy="no-referrer">
                </a>
            @endif
        </template>
    @endforeach
</aside>
@endif
