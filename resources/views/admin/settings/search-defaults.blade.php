@extends('layouts.admin')

@section('title', 'Default SEO')
@section('workspaceTitle', 'Default SEO')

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

    <dl class="small mb-4">
        <dt>Canonical origin</dt>
        <dd>{{ \App\Support\PublicUrl::origin() ?? 'Configure a valid APP_URL in the environment.' }}</dd>
        <dt>Structured data publisher</dt>
        <dd>{{ config('seo.publisher_name') ?: 'Publisher markup is unavailable until a verified name is configured.' }}</dd>
    </dl>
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
<div class="admin-card p-4 mt-3">
    <h2 class="h5 fw-bold mb-3">Content redirects</h2>
    <form method="POST" action="{{ route('admin.settings.seo.redirects.save') }}" data-single-submit>
        @csrf
        @method('PUT')
        <div class="row g-3 align-items-start">
            <div class="col-md-3">
                <label class="form-label" for="redirect_locale">Language</label>
                <select class="form-select" id="redirect_locale" name="redirect_locale" required>
                    @foreach ($redirectLocales as $locale)
                    <option value="{{ $locale->code }}" @selected(old('redirect_locale') === $locale->code)>{{ $locale->native_name }}</option>
                    @endforeach
                </select>
                @error('redirect_locale')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="old_path">Old path</label>
                <input class="form-control" id="old_path" name="old_path" maxlength="190" value="{{ old('old_path') }}" required>
                @error('old_path')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-5">
                <label class="form-label" for="destination_path">Destination path</label>
                <input class="form-control" id="destination_path" name="destination_path" maxlength="500" value="{{ old('destination_path') }}" required aria-describedby="redirect-destination-help">
                <div id="redirect-destination-help" class="form-text">Use a path in the same content section, such as /news/updated-slug.</div>
                @error('destination_path')<div class="text-danger" role="alert">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="redirect-status">Status code</label>
                <select class="form-select" id="redirect-status" name="status_code">
                    @foreach ([301 => '301 Permanent', 302 => '302 Temporary', 307 => '307 Temporary', 308 => '308 Permanent'] as $code => $label)
                    <option value="{{ $code }}" @selected((int) old('status_code', 301) === $code)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status_code')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="redirect_active">Availability</label>
                <select class="form-select" id="redirect_active" name="redirect_active">
                    <option value="1">Active</option>
                    <option value="0" @selected(old('redirect_active') === '0')>Inactive</option>
                </select>
                @error('redirect_active')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
        </div>
        <button type="submit" class="btn btn-admin-red mt-3" data-loading-text="Saving…">Save redirect</button>
    </form>
    @if ($redirects->isNotEmpty())
    <div class="table-responsive mt-4" role="region" aria-label="Redirect mappings" tabindex="0">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th scope="col">Language</th><th scope="col">Old path</th><th scope="col">Destination</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @foreach ($redirects as $redirect)
                <tr>
                    <td>{{ $redirect->locale }}</td>
                    <td class="text-break">{{ $redirect->old_path }}</td>
                    <td class="text-break">{{ $redirect->destination_path }}</td>
                    <td>{{ $redirect->status_code }} / {{ $redirect->is_active ? 'Active' : 'Inactive' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $redirects->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
