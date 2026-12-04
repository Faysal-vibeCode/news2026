@php
$publicSite = isset($publicSite) && is_array($publicSite) ? $publicSite : [];
$brand = is_string($publicSite['brand'] ?? null) && $publicSite['brand'] !== '' ? $publicSite['brand'] : config('app.name');
$groups = [
'Footer' => is_array($publicSite['footer_links'] ?? null) ? $publicSite['footer_links'] : [],
'Legal' => is_array($publicSite['legal_links'] ?? null) ? $publicSite['legal_links'] : [],
'Social' => is_array($publicSite['social_links'] ?? null) ? $publicSite['social_links'] : [],
];
@endphp
<footer class="site-footer">
    <div class="site-footer-main">
        <div class="site-footer-brand">
            <p class="site-footer-name">{{ $brand }}</p>
            @if (! empty($publicSite['tagline']))
            <p>{{ $publicSite['tagline'] }}</p>
            @endif
            @if (! empty($publicSite['email']))
            <p><a href="mailto:{{ $publicSite['email'] }}">{{ $publicSite['email'] }}</a></p>
            @endif
            @if (! empty($publicSite['phone']))
            <p>{{ $publicSite['phone'] }}</p>
            @endif
            @if (! empty($publicSite['address']))
            <p>{{ $publicSite['address'] }}</p>
            @endif
        </div>
        @foreach ($groups as $label => $links)
        @if (count($links) > 0)
        <nav aria-label="{{ $label }}">
            @foreach ($links as $link)
            <a href="{{ $link['href'] }}" @if (! empty($link['external'])) rel="noopener noreferrer" target="_blank" @endif>{{ $link['label'] }}</a>
            @endforeach
        </nav>
        @endif
        @endforeach
        @if (app(\App\Services\Advertising\AdDelivery::class)->preferencesAvailable(request()) || request()->routeIs('ads.preferences'))
        <nav aria-label="{{ app()->getLocale() === 'bn' ? 'বিজ্ঞাপনের গোপনীয়তা' : 'Advertising privacy' }}">
            <a href="{{ route('ads.preferences') }}">{{ app()->getLocale() === 'bn' ? 'বিজ্ঞাপন পছন্দ' : 'Advertising preferences' }}</a>
        </nav>
        @endif
    </div>
    <p class="site-copyright">{{ $publicSite['copyright'] ?? ('© ' . now()->year . ' ' . $brand) }}</p>
</footer>
