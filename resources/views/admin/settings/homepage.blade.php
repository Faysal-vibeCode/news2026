@extends('layouts.admin')

@section('title', 'Homepage — ' . config('app.name', 'News Web Application'))

@php
$labels = [
'hero' => 'Hero',
'categories' => 'Category filters',
'stories' => 'Stories',
'news' => 'News',
'latest-news' => 'Latest News',
'all-news' => 'All News',
];
$titleKeys = ['stories', 'news', 'latest-news', 'all-news'];
$seeAllKeys = ['stories', 'latest-news', 'all-news'];
@endphp

@section('content')
<div class="admin-card p-4">
    <h1 class="h4 fw-bold mb-2">Homepage</h1>
    <p class="small text-secondary mb-4">Section order is fixed. These controls change titles and visibility only.</p>

    <form method="POST" action="{{ route('admin.settings.homepage.update') }}" novalidate data-single-submit>
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label for="hero_heading" class="form-label fw-semibold">Hero heading</label>
            <input id="hero_heading" name="hero_heading" type="text" maxlength="160" class="form-control @error('hero_heading') is-invalid @enderror" value="{{ old('hero_heading', $heroHeading) }}">
            @error('hero_heading')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="hero_supporting_text" class="form-label fw-semibold">Hero supporting text</label>
            <textarea id="hero_supporting_text" name="hero_supporting_text" maxlength="300" rows="3" class="form-control @error('hero_supporting_text') is-invalid @enderror">{{ old('hero_supporting_text', $heroSupporting) }}</textarea>
            @error('hero_supporting_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="search_label" class="form-label fw-semibold">Search label</label>
            <input id="search_label" name="search_label" type="text" maxlength="40" class="form-control" value="{{ old('search_label', $searchLabel) }}">
        </div>
        <div class="mb-3">
            <label for="search_placeholder" class="form-label fw-semibold">Search placeholder</label>
            <input id="search_placeholder" name="search_placeholder" type="text" maxlength="40" class="form-control" value="{{ old('search_placeholder', $searchPlaceholder) }}">
        </div>
        <div class="mb-4">
            <label for="search_button_label" class="form-label fw-semibold">Search button</label>
            <input id="search_button_label" name="search_button_label" type="text" maxlength="40" class="form-control" value="{{ old('search_button_label', $searchButton) }}">
        </div>

        @foreach ($labels as $key => $label)
        @php
        $visible = filter_var(old('sections.' . $key . '.visible', ($sections[$key]['visible'] ?? true) ? '1' : '0'), FILTER_VALIDATE_BOOLEAN);
        @endphp
        <fieldset class="border rounded p-3 mb-3">
            <legend class="float-none w-auto px-2 fs-6 fw-bold">{{ $label }}</legend>
            <div class="form-check admin-check mb-2">
                <input type="hidden" name="sections[{{ $key }}][visible]" value="0">
                <input class="form-check-input" type="checkbox" id="section-{{ $key }}-visible" name="sections[{{ $key }}][visible]" value="1" @checked($visible)>
                <label class="form-check-label" for="section-{{ $key }}-visible">Visible</label>
            </div>
            @if (in_array($key, $titleKeys, true))
            <div class="mb-2">
                <label for="section-{{ $key }}-title" class="form-label">Section title</label>
                <input id="section-{{ $key }}-title" name="sections[{{ $key }}][title]" type="text" maxlength="80" class="form-control" value="{{ old('sections.' . $key . '.title', $sections[$key]['title'] ?? '') }}">
            </div>
            @endif
            @if (in_array($key, $seeAllKeys, true))
            <div class="mb-0">
                <label for="section-{{ $key }}-see-all" class="form-label">See-all label</label>
                <input id="section-{{ $key }}-see-all" name="sections[{{ $key }}][see_all]" type="text" maxlength="40" class="form-control" value="{{ old('sections.' . $key . '.see_all', $sections[$key]['see_all'] ?? '') }}">
            </div>
            @endif
        </fieldset>
        @endforeach

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-admin-red px-4" data-loading-text="Saving...">Save homepage</button>
            <a class="btn btn-outline-dark" href="{{ route('admin.dashboard') }}">Cancel</a>
        </div>
    </form>
</div>
@endsection