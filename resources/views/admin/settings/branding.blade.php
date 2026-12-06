@extends('layouts.admin')

@php
    $heading = ['company' => 'Company Name', 'logo' => 'Logo', 'branding' => 'Branding'][$section];
@endphp

@section('title', $heading.' — '.config('app.name', 'News Web Application'))

@section('content')
<div class="admin-card p-4">
    <h1 class="h4 fw-bold mb-2">{{ $heading }}</h1>
    @if ($showCompany)
    <p class="small text-secondary mb-4">
        Empty name falls back to the application name on the public site.
    </p>
    @endif

    @if ($showLogo)
    @if ($logoChoices === [] && $faviconChoices === [])
    <p>No eligible public image is available. Upload and explicitly release an image to use it here.</p>
    @endif
    @if ($logoHidden)
    <p class="mb-2">The saved logo is not a public image with cleared rights, so the site hides it.</p>
    @endif
    @if ($faviconHidden)
    <p class="mb-2">The saved favicon is not a public image with cleared rights, so the site hides it.</p>
    @endif
    @endif

    <form method="POST" action="{{ route('admin.settings.'.$section.'.update') }}" novalidate data-single-submit>
        @csrf
        @method('PUT')

        @if ($showCompany)
        <div class="mb-3">
            <label for="brand_name" class="form-label fw-semibold">{{ $section === 'company' ? 'Company name' : 'Website name' }}</label>
            <input id="brand_name" name="brand_name" type="text" maxlength="80" class="form-control @error('brand_name') is-invalid @enderror" value="{{ old('brand_name', $brandName) }}">
            @error('brand_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="tagline" class="form-label fw-semibold">Website description</label>
            <textarea id="tagline" name="tagline" maxlength="240" rows="3" class="form-control @error('tagline') is-invalid @enderror">{{ old('tagline', $tagline) }}</textarea>
            @error('tagline')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="copyright_text" class="form-label fw-semibold">Copyright</label>
            <input id="copyright_text" name="copyright_text" type="text" maxlength="180" class="form-control @error('copyright_text') is-invalid @enderror" value="{{ old('copyright_text', $copyright) }}">
            @error('copyright_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        @endif

        @if ($showLogo)
        <div class="mb-3">
            <label for="logo_media_id" class="form-label fw-semibold">Logo</label>
            <select id="logo_media_id" name="logo_media_id" class="form-select @error('logo_media_id') is-invalid @enderror">
                <option value="">None</option>
                @foreach ($logoChoices as $choice)
                <option value="{{ $choice['id'] }}" @selected((string) old('logo_media_id', $logoId)===(string) $choice['id'])>
                    {{ $choice['label'] }}{{ $choice['eligible'] ? '' : ' (hidden on the site)' }}
                </option>
                @endforeach
            </select>
            @error('logo_media_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <x-cms.media-picker name="logo_media_id" :value="$logoId" />
        </div>

        <div class="mb-4">
            <label for="favicon_media_id" class="form-label fw-semibold">Favicon</label>
            <select id="favicon_media_id" name="favicon_media_id" class="form-select @error('favicon_media_id') is-invalid @enderror">
                <option value="">None</option>
                @foreach ($faviconChoices as $choice)
                <option value="{{ $choice['id'] }}" @selected((string) old('favicon_media_id', $faviconId)===(string) $choice['id'])>
                    {{ $choice['label'] }}{{ $choice['eligible'] ? '' : ' (hidden on the site)' }}
                </option>
                @endforeach
            </select>
            @error('favicon_media_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <x-cms.media-picker name="favicon_media_id" :value="$faviconId" />
        </div>
        @endif

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-admin-red px-4" data-loading-text="Saving...">Save {{ strtolower($heading) }}</button>
            <a class="btn btn-outline-dark" href="{{ route('admin.dashboard') }}">Cancel</a>
        </div>
    </form>
</div>
@if ($section === 'logo')
<section class="admin-card mt-3 p-3 p-lg-4">
    <h2 class="h5">Dashboard icon</h2>
    <form method="POST" action="{{ route('admin.settings.logo.icon') }}" data-single-submit>
        @csrf @method('PUT')
        <label class="form-label" for="dashboard-icon">Font Awesome icon code</label>
        <input type="text" class="form-control mb-3" id="dashboard-icon" name="icon" maxlength="120"
            value="{{ old('icon', app(\App\Services\SiteConfigurationService::class)->getOperationalSetting('admin.workspace_icon')) }}"
            placeholder="fa-solid fa-newspaper">
        <button type="submit" class="btn btn-admin-red">Save Icon</button>
    </form>
</section>
@endif
@endsection
