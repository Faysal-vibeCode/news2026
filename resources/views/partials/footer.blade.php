@php
$publicSite = isset($publicSite) && is_array($publicSite) ? $publicSite : [];
$brand = is_string($publicSite['brand'] ?? null) && $publicSite['brand'] !== '' ? $publicSite['brand'] : config('app.name');
$groups = [
'links' => $publicSite['footer_links'] ?? [],
'policies' => $publicSite['legal_links'] ?? [],
];
$socialLinks = $publicSite['social_links'] ?? [];
$preferences = app(\App\Services\Advertising\AdDelivery::class)->preferencesAvailable(request()) || request()->routeIs('ads.preferences');
@endphp
<footer class="site-footer">
    <div class="site-footer-main">
        <div class="site-footer-brand">
            <p class="site-footer-name">{{ $brand }}</p>
            @if (! empty($publicSite['footer_description']))
            <p>{{ $publicSite['footer_description'] }}</p>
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
        @foreach ($groups as $group => $links)
        @if ($links !== [] || ($group === 'policies' && ($socialLinks !== [] || $preferences)))
        <div class="site-footer-column">
            @if ($links !== [])
            <nav aria-label="{{ __('footer.'.$group) }}">
                @foreach ($links as $link)
                <a href="{{ $link['href'] }}" @if ($link['external']) rel="noopener noreferrer" target="_blank" @endif @if ($link['current']) aria-current="page" @endif>{{ $link['label'] }}</a>
                @endforeach
            </nav>
            @endif
            @if ($group === 'policies' && $socialLinks !== [])
            <nav class="footer-social-profiles" aria-label="{{ __('footer.social') }}">
                @foreach ($socialLinks as $link)
                @php($platform = \App\Support\PublicSocialProfile::platform($link['href']))
                @if ($platform)
                <a href="{{ $link['href'] }}" aria-label="{{ $link['label'] }}" title="{{ $link['label'] }}" rel="noopener noreferrer" @if($link['new_tab']) target="_blank" @endif>
                    <span class="social-platform-icon" aria-hidden="true">{{ \App\Support\PublicSocialProfile::PLATFORMS[$platform][1] }}</span>
                    <span class="visually-hidden">{{ $link['label'] }}</span>
                </a>
                @endif
                @endforeach
            </nav>
            @endif
            @if ($group === 'policies' && $preferences)
            <nav aria-label="{{ __('footer.ad_privacy') }}">
                <a href="{{ \App\Support\PublicUrl::route('ads.preferences') }}">{{ __('footer.ad_preferences') }}</a>
            </nav>
            @endif
        </div>
        @endif
        @endforeach
    </div>
    <p class="site-copyright">{{ $publicSite['copyright'] ?? ('© ' . now()->year . ' ' . $brand) }}</p>
</footer>
