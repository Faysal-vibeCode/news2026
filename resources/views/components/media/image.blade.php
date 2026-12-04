@props(['set' => [], 'url' => null, 'alt' => '', 'width' => null, 'height' => null, 'priority' => false, 'eager' => false, 'sizes' => '(max-width: 767px) 100vw, 640px', 'imageClass' => ''])
@php
$src=$set['url'] ?? $url;
$width=$set['width'] ?? $width;
$height=$set['height'] ?? $height;
$srcsets=$set['srcsets'] ?? [];
@endphp
@if ($src)
<picture class="media-picture">
    @foreach (['avif'=>'image/avif','webp'=>'image/webp'] as $format=>$mime)
    @if (! empty($srcsets[$format]))<source type="{{ $mime }}" srcset="{{ $srcsets[$format] }}" sizes="{{ $sizes }}">@endif
    @endforeach
    <img src="{{ $src }}" alt="{{ $alt }}" class="{{ $imageClass }}" @if ($width) width="{{ (int)$width }}" @endif @if ($height) height="{{ (int)$height }}" @endif
        @if (! empty($srcsets[$set['fallback'] ?? ''])) srcset="{{ $srcsets[$set['fallback']] }}" sizes="{{ $sizes }}" @endif
        loading="{{ $priority || $eager ? 'eager' : 'lazy' }}" @if ($priority) fetchpriority="high" @endif decoding="async" data-media-fallback>
</picture><span class="media-placeholder {{ $imageClass }}" hidden aria-hidden="true" @if($width && $height) style="aspect-ratio: {{ max(1,(int)$width) }} / {{ max(1,(int)$height) }}" @endif></span>
@endif
