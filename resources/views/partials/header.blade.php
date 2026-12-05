@php
$publicSite = isset($publicSite) && is_array($publicSite) ? $publicSite : [];
$brand = is_string($publicSite['brand'] ?? null) && $publicSite['brand'] !== '' ? $publicSite['brand'] : config('app.name');
$headerLinks = is_array($publicSite['header_links'] ?? null) ? $publicSite['header_links'] : [];
$locales = is_array($publicSite['locales'] ?? null) ? $publicSite['locales'] : [];
$searchHref = \App\Support\PublicUrl::route('search.index');
$hasSearch = false;

foreach ($headerLinks as $link) {
if (is_array($link) && ($link['href'] ?? null) === $searchHref) {
$hasSearch = true;
break;
}
}
@endphp
<header class="site-header">
    <div class="site-header-bar">
        <a class="site-brand" href="{{ \App\Support\PublicUrl::route('home') }}">
            @if (! empty($publicSite['logo_url']))
            <x-media.image :set="$publicSite['logo_set'] ?? []" :url="$publicSite['logo_url']" alt="" :width="40" :height="40" :eager="true" sizes="40px" />
            @endif
            <span>{{ $brand }}</span>
        </a>
        <button class="site-nav-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#site-nav" aria-controls="site-nav" aria-expanded="false" aria-label="{{ __('interface.menu') }}">
            <span class="site-nav-toggle-bar"></span>
            <span class="site-nav-toggle-bar"></span>
            <span class="site-nav-toggle-bar"></span>
        </button>
        <nav id="site-nav" class="site-nav collapse d-lg-flex" aria-label="{{ __('interface.primary') }}">
            @forelse ($headerLinks as $link)
            <a href="{{ $link['href'] }}" @if (! empty($link['current'])) aria-current="page" @endif @if (! empty($link['external'])) rel="noopener noreferrer" target="_blank" @endif>{{ $link['label'] }}</a>
            @empty
            <a href="{{ \App\Support\PublicUrl::route('home') }}" @if (request()->routeIs('home')) aria-current="page"@endif>{{ __('interface.home') }}</a>
            @endforelse
            @unless ($hasSearch)
            <a href="{{ $searchHref }}" @if (request()->routeIs('search.index')) aria-current="page"@endif>{{ __('interface.search') }}</a>
            @endunless
        </nav>
        @if (count($locales) > 1)
        <div class="site-locales" role="group" aria-label="{{ __('interface.language') }}">
            @foreach ($locales as $locale)
            @continue(! is_array($locale) || empty($locale['code']))
            <form method="POST" action="{{ route('locale.switch') }}">
                @csrf
                <input type="hidden" name="locale" value="{{ $locale['code'] }}">
                <button type="submit" lang="{{ $locale['code'] }}" class="locale-pill @if (($publicLocale ?? null) === $locale['code']) is-active @endif" @if (($publicLocale ?? null)===$locale['code']) aria-current="true" @endif>{{ $locale['native_name'] ?? $locale['name'] ?? $locale['code'] }}</button>
            </form>
            @endforeach
        </div>
        @endif
    </div>
</header>
