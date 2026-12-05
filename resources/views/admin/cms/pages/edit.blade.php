@extends('layouts.admin')
@section('title', 'Page Editor — '.config('app.name'))
@php
$fields = $copy['translations'][$locale] ?? [];
$section = $copy['sections'][$locale] ?? [];
$faqItems = array_filter((array) old('faq_items', $section['faq_items'] ?? []), 'is_array');
@endphp
@section('content')
<section class="admin-card p-3 p-lg-4 mb-4"><h1 class="h4">{{ $page->exists ? 'Edit Page: '.$page->route_key : 'Create Page' }}</h1>
    @if ($preset !== null)<p>Enter the owner's reviewed policy text before publication.</p>@endif
    @if ($page->exists)<p>Public state: {{ $page->status->value }} · Working revision: {{ $copy['status'] }}</p><nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Page languages">@foreach ($locales as $language)<a class="btn btn-sm btn-outline-dark" href="{{ route('admin.pages.edit', ['page' => $page, 'locale' => $language->code]) }}" lang="{{ $language->code }}" @if ($language->code === $locale) aria-current="page" @endif>{{ $language->native_name }}</a>@endforeach</nav>@endif
    @if ($page->route_key === 'home')<p class="small">Hero copy and section visibility use the existing <a href="{{ route('admin.settings.homepage') }}">Homepage settings</a>. This editor controls page metadata.</p>@endif
    <form method="POST" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" data-single-submit novalidate>
        @csrf @if ($page->exists) @method('PUT') @endif<input type="hidden" name="revision_id" value="{{ $page->current_revision_id ?? 0 }}">
        @if ($page->exists)
            <input type="hidden" name="locale" value="{{ $locale }}">
        @else
            <label for="page-locale" class="form-label">Language</label><select id="page-locale" name="locale" class="form-select mb-3">@foreach ($locales as $language)<option value="{{ $language->code }}" @selected(old('locale', $locale) === $language->code)>{{ $language->native_name }}</option>@endforeach</select>
        @endif
        @if (! $page->exists)<label for="page-group" class="form-label">Page group</label><select id="page-group" name="page_group" class="form-select mb-3">@foreach (['public','legal','editorial'] as $group)<option value="{{ $group }}" @selected(old('page_group', $preset === null ? 'public' : 'legal') === $group)>{{ ucfirst($group) }}</option>@endforeach</select>@else<input type="hidden" name="page_group" value="{{ $page->page_group }}">@endif
        <x-cms.field name="title" label="Page title" :value="$fields['title'] ?? ''" max="255" :required="true" />
        @if($page->page_group !== 'system_template')<label for="page-featured-media" class="form-label">Page image</label><select id="page-featured-media" name="featured_media_id" class="form-select mb-2"><option value="">None</option>@foreach($mediaOptions as $image)<option value="{{ $image->id }}" @selected(old('featured_media_id',$section['media_id'] ?? '') == $image->id)>#{{ $image->id }} · {{ $image->alt_text ?: $image->original_filename }}</option>@endforeach</select><x-cms.media-picker name="featured_media_id" :value="$section['media_id'] ?? null" />@endif
        @if (! $page->exists || str_starts_with($page->route_key, 'page.'))<x-cms.field name="slug" label="URL slug" :value="$fields['slug'] ?? ''" max="180" help="Custom pages use /pages/slug. Published URLs stay fixed." />@endif
        @if ($page->route_key !== 'home')<x-cms.field name="body_sanitized" label="Page body or listing introduction" type="richtext" rows="15" :value="$fields['body_sanitized'] ?? ''" max="200000" help="Use approved content. Save, then preview the sanitized result." />@endif
        @if ($page->route_key === 'faq')
        <fieldset class="border rounded p-3 mb-3"><legend class="float-none w-auto px-2 fs-6">FAQ items</legend><div data-repeat-list="faq" data-next-index="{{ $faqItems ? max(array_map('intval', array_keys($faqItems))) + 1 : 0 }}">@foreach ($faqItems as $index => $item)@include('admin.cms.pages.faq-item', compact('index', 'item'))@endforeach</div><template data-repeat-template="faq">@include('admin.cms.pages.faq-item', ['index' => '__INDEX__', 'item' => []])</template><button class="btn btn-outline-dark" type="button" data-repeat-add="faq">Add FAQ item</button></fieldset>
        @endif
        @if (in_array($page->route_key, ['search', 'stories', 'latest-news', 'all-news', 'blog.index']))<x-cms.field name="empty_message" label="Empty results message" :value="$section['empty_message'] ?? ''" max="500" />@endif
        @if ($page->route_key === 'search')<x-cms.field name="search_placeholder" label="Search placeholder" :value="$section['search_placeholder'] ?? ''" max="120" />@endif
        <x-cms.field name="seo_title" label="SEO title" :value="$fields['seo_title'] ?? ''" max="255" />
        <x-cms.field name="seo_description" label="Meta description" :value="$fields['seo_description'] ?? ''" max="500" />
        <x-cms.field name="canonical_url" label="Canonical URL" :value="$fields['canonical_url'] ?? ''" max="500" />
        <label for="page-robots" class="form-label">Indexing on production</label><select id="page-robots" name="robots_directive" class="form-select mb-3">@foreach (['index,follow','noindex,follow','noindex,nofollow'] as $robots)<option value="{{ $robots }}" @selected(old('robots_directive', $fields['robots_directive'] ?? 'index,follow') === $robots)>{{ $robots }}</option>@endforeach</select>
        <x-cms.field name="effective_at" label="Policy effective time (UTC)" type="datetime-local" :value="\App\Support\CmsContent::dateInput($fields['effective_at'] ?? null)" />
        <x-cms.field name="change_note" label="Revision note" max="255" :required="true" />
        <div class="d-flex flex-wrap gap-2"><button type="submit" class="btn btn-admin-red">Save Draft</button><a class="btn btn-outline-dark" href="{{ route('admin.pages.index') }}">Cancel</a></div>
    </form>
    @if ($page->exists && isset($copy['translations'][$locale]))<a class="btn btn-outline-dark mt-3" target="_blank" rel="noopener" href="{{ route('admin.pages.preview', ['page' => $page, 'locale' => $locale]) }}">Preview saved revision</a>@endif
</section>
@if ($page->exists)
<section class="admin-card p-3 p-lg-4 mb-4"><h2 class="h5">Publication</h2><form method="POST" action="{{ route('admin.pages.action', ['page' => $page, 'action' => 'publish']) }}" data-single-submit>
    @csrf<input type="hidden" name="revision_id" value="{{ $page->current_revision_id ?? 0 }}">
    <x-cms.field name="notes" label="Publication or archival note" max="255" :required="true" />
    @if (in_array($page->page_group, ['legal','editorial']))<label class="form-check admin-check"><input class="form-check-input" type="checkbox" name="reviewed" value="yes"><span>I have reviewed this owner-approved legal or editorial copy</span></label>@endif
    <label class="form-check admin-check"><input class="form-check-input" type="checkbox" name="confirm" value="yes" required><span>Confirm this page action</span></label>
    <div class="d-flex flex-wrap gap-2 mt-3">
    @if ($copy['status'] === 'draft' && ! empty($copy['translations']))<button class="btn btn-admin-red" type="submit">Publish</button>@endif
    @if (! $page->is_system_mandatory && $page->status !== \App\Enums\PageStatus::Archived)<button class="btn btn-outline-dark" type="submit" formaction="{{ route('admin.pages.action', ['page' => $page, 'action' => 'archive']) }}">Archive</button>@endif
    @if (! $page->is_system_mandatory && str_starts_with($page->route_key, 'page.') && ! $page->translations()->whereNotNull('published_at')->exists())<button class="btn btn-outline-dark" type="submit" formaction="{{ route('admin.pages.action', ['page' => $page, 'action' => 'delete']) }}">Delete Draft</button>@endif
    </div></form></section>
@include('admin.cms.history', ['kind' => 'page'])
@endif
@endsection
