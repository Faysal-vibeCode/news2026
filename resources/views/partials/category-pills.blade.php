@if (! empty($showCategoryPills))
<nav class="category-pills" aria-label="{{ __('interface.categories') }}">
    <a class="category-pill @if (request()->routeIs('home', 'all-news.index')) is-active @endif" href="{{ \App\Support\PublicUrl::route('all-news.index') }}" @if (request()->routeIs('all-news.index')) aria-current="page" @elseif (request()->routeIs('home')) aria-current="true" @endif>{{ __('interface.all') }}</a>
    @foreach ($categories ?? [] as $category)
    @php
    $translation = $category->translations->first();
    $name = $translation?->name ?? $category->default_name;
    $slug = $translation?->slug ?? $category->slug;
    @endphp
    <a class="category-pill @if (($activeSlug ?? null) === $slug) is-active @endif" href="{{ \App\Support\PublicUrl::route('category.show', ['slug' => $slug]) }}" @if (($activeSlug ?? null)===$slug) aria-current="page" @endif>{{ $name }}</a>
    @endforeach
</nav>
@endif
