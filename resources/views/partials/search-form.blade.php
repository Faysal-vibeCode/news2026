<form class="hero-search" method="GET" action="{{ route('search.index') }}" role="search">
    @if (! (request()->attributes->get('resolved_locale')['is_default'] ?? true))
    <input type="hidden" name="locale" value="{{ app()->getLocale() }}">
    @endif
    <label class="visually-hidden" for="{{ $inputId ?? 'site-search' }}">{{ $label ?? 'Search' }}</label>
    <input id="{{ $inputId ?? 'site-search' }}" type="search" name="q" maxlength="120" value="{{ $query ?? '' }}" placeholder="{{ $placeholder ?? 'Search' }}">
    <button type="submit">{{ $button ?? 'Search' }}</button>
</form>
