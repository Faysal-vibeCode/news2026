@extends('layouts.admin')
@section('title', 'Category Editor — '.config('app.name'))
@section('content')
<section class="admin-card p-3 p-lg-4"><h1 class="h4">{{ $category->exists ? 'Edit Category' : 'Add Category' }}</h1>
    @if ($category->exists)<nav aria-label="Category languages" class="d-flex flex-wrap gap-2 mb-3">@foreach ($locales as $language)<a class="btn btn-sm btn-outline-dark" href="{{ route('admin.categories.edit', ['category' => $category, 'locale' => $language->code]) }}" lang="{{ $language->code }}" @if ($language->code === $locale) aria-current="page" @endif>{{ $language->native_name }}</a>@endforeach</nav>@endif
    <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" data-single-submit novalidate>
        @csrf @if ($category->exists) @method('PUT') @endif
        <input type="hidden" name="version" value="{{ $category->exists ? \App\Services\CategoryCmsService::version($category) : '' }}">
        @if ($category->exists)
            <input type="hidden" name="locale" value="{{ $locale }}">
        @else
            <label for="category-locale" class="form-label">Language</label><select id="category-locale" name="locale" class="form-select mb-3">@foreach ($locales as $language)<option value="{{ $language->code }}" @selected(old('locale', $locale) === $language->code)>{{ $language->native_name }}</option>@endforeach</select>
        @endif
        <x-cms.field name="name" label="Name" :value="$translation?->name ?? ($locale === 'en' ? $category->default_name : '')" max="120" :required="true" />
        <x-cms.field name="slug" label="Slug" :value="$translation?->slug ?? ($locale === 'en' ? $category->slug : '')" max="180" help="Leave blank to generate from the name. URLs with publication history stay fixed." />
        <x-cms.field name="description" label="Description" type="textarea" :value="$translation?->description ?? ''" max="3000" />
        <x-cms.field name="sort_order" label="Display order" type="number" :value="$category->sort_order ?? 0" min="0" max="100000" :required="true" />
        <x-cms.check name="is_active" label="Category visible" :value="$category->is_active ?? true" />
        <x-cms.check name="translation_active" label="Translation visible" :value="$translation?->is_active ?? true" />
        <x-cms.field name="seo_title" label="SEO title" :value="$translation?->seo_title ?? ''" max="255" />
        <x-cms.field name="seo_description" label="Meta description" :value="$translation?->seo_description ?? ''" max="500" />
        <div class="d-flex flex-wrap gap-2"><button type="submit" class="btn btn-admin-red">Save Category</button><a class="btn btn-outline-dark" href="{{ route('admin.categories.index') }}">Cancel</a></div>
    </form>
    @if ($category->exists)
    @if ($category->is_active)<a class="btn btn-outline-dark mt-3" href="{{ route('category.show', ['slug' => $translation?->slug ?? $category->slug, 'locale' => $locale]) }}">View public category</a>@endif
    @if (! $category->articles()->exists())
    <form class="mt-4 border-top pt-3" method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-single-submit>
        @csrf @method('DELETE')<input type="hidden" name="version" value="{{ \App\Services\CategoryCmsService::version($category) }}">
        <label class="form-check admin-check"><input class="form-check-input" type="checkbox" name="confirm" value="yes" required><span>Confirm deletion of this unused category</span></label><button class="btn btn-outline-dark" type="submit">Delete Category</button>
    </form>
    @else<p class="small mt-3">This category has articles and cannot be deleted.</p>@endif
    @endif
</section>
@endsection
