@extends('layouts.admin')

@section('title', 'SEO — ' . config('app.name', 'News Web Application'))

@section('content')
<div class="admin-card p-4">
    <h1 class="h4 fw-bold mb-2">Default SEO</h1>
    <p class="small text-secondary mb-4">
        These defaults apply when a public page has no own title or description. Article and page SEO stay with the content editor.
    </p>

    <div class="admin-list-row d-flex flex-wrap justify-content-between gap-2 mb-4">
        <strong>Website identity</strong>
        <span>{{ $brandName ?: config('app.name') }}</span>
    </div>

    <form method="POST" action="{{ route('admin.settings.seo.update') }}" novalidate data-single-submit>
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label for="default_meta_title" class="form-label fw-semibold">Default meta title</label>
            <input id="default_meta_title" name="default_meta_title" type="text" maxlength="70" class="form-control @error('default_meta_title') is-invalid @enderror" value="{{ old('default_meta_title', $metaTitle) }}">
            @error('default_meta_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="default_meta_description" class="form-label fw-semibold">Default meta description</label>
            <textarea id="default_meta_description" name="default_meta_description" maxlength="160" rows="3" class="form-control @error('default_meta_description') is-invalid @enderror">{{ old('default_meta_description', $metaDescription) }}</textarea>
            @error('default_meta_description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="social_share_title" class="form-label fw-semibold">Default social title</label>
            <input id="social_share_title" name="social_share_title" type="text" maxlength="70" class="form-control @error('social_share_title') is-invalid @enderror" value="{{ old('social_share_title', $socialTitle) }}">
            @error('social_share_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-4">
            <label for="social_share_description" class="form-label fw-semibold">Default social description</label>
            <textarea id="social_share_description" name="social_share_description" maxlength="200" rows="3" class="form-control @error('social_share_description') is-invalid @enderror">{{ old('social_share_description', $socialDescription) }}</textarea>
            @error('social_share_description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <label for="default-social-media" class="form-label">Default social image</label><select id="default-social-media" name="og_image_media_id" class="form-select mb-2"><option value="">None</option>@foreach($socialImageChoices as $choice)<option value="{{ $choice['id'] }}" @selected(old('og_image_media_id',$socialImageId) == $choice['id'])>{{ $choice['label'] }}</option>@endforeach</select><x-cms.media-picker name="og_image_media_id" :value="$socialImageId" />
        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-admin-red px-4" data-loading-text="Saving...">Save SEO</button>
            <a class="btn btn-outline-dark" href="{{ route('admin.dashboard') }}">Cancel</a>
        </div>
    </form>
</div>
@endsection
