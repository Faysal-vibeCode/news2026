<form class="hero-search" method="GET" action="{{ route('search.index') }}" role="search">
    <label class="visually-hidden" for="{{ $inputId ?? 'site-search' }}">{{ $label ?? 'Search' }}</label>
    <input id="{{ $inputId ?? 'site-search' }}" type="search" name="q" maxlength="120" value="{{ $query ?? '' }}" placeholder="{{ $placeholder ?? 'Search' }}">
    <button type="submit">{{ $button ?? 'Search' }}</button>
</form>