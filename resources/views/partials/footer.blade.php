@php
$publicSite = isset($publicSite) && is_array($publicSite) ? $publicSite : [];
$brand = is_string($publicSite['brand'] ?? null) && $publicSite['brand'] !== '' ? $publicSite['brand'] : config('app.name');
$groups = [
'links' => $publicSite['footer_links'] ?? [],
'policies' => $publicSite['legal_links'] ?? [],
];
$socialLinks = $publicSite['social_links'] ?? [];
$feed = $publicSite['footer_feed'] ?? null;
$outlineIcons = ['facebook', 'instagram', 'x', 'youtube', 'linkedin', 'telegram', 'github'];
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
        @if ($links !== [] || ($group === 'policies' && $preferences))
        <div class="site-footer-column">
            @if ($links !== [])
            <nav aria-label="{{ __('footer.'.$group) }}">
                @foreach ($links as $link)
                <a href="{{ $link['href'] }}" @if ($link['external']) rel="noopener noreferrer" target="_blank" @endif @if ($link['current']) aria-current="page" @endif>{{ $link['label'] }}</a>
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
    @if ($socialLinks !== [] || $feed)
    <section class="footer-follow" aria-labelledby="footer-follow-title">
        <h2 id="footer-follow-title">{{ __('footer.follow_us') }}</h2>
        <nav class="footer-social-profiles" aria-labelledby="footer-follow-title">
            @foreach ($socialLinks as $link)
            @php($platform = \App\Support\PublicSocialProfile::platform($link['href']))
            @if ($platform)
            <a href="{{ $link['href'] }}" aria-label="{{ $link['label'] }}" title="{{ $link['label'] }}" rel="noopener noreferrer" @if($link['new_tab']) target="_blank" @endif>
                @if (in_array($platform, $outlineIcons, true))
                <x-interface-icon :name="$platform" />
                @else
                <span class="social-platform-icon" aria-hidden="true">{{ \App\Support\PublicSocialProfile::PLATFORMS[$platform][1] }}</span>
                @endif
            </a>
            @endif
            @endforeach
            @if ($feed)
            <a href="{{ $feed['href'] }}" aria-label="{{ $feed['label'] }}" title="{{ $feed['label'] }}" @if ($feed['external']) rel="noopener noreferrer" target="_blank" @endif><x-interface-icon name="rss" /></a>
            @endif
        </nav>
    </section>
    @endif
    <p class="site-copyright">{{ $publicSite['copyright'] ?? ('© ' . now()->year . ' ' . $brand) }}</p>
</footer>
