@extends('layouts.admin')

@section('title', 'Footer — ' . config('app.name', 'News Web Application'))

@section('content')
<div class="admin-card p-4">
    <h1 class="h4 fw-bold mb-2">Footer</h1>
    <p class="small text-secondary mb-3">Leave contact fields empty to hide them. A blank description uses the site tagline.</p>
    <div class="d-flex flex-wrap gap-3 small mb-3">
        <a href="{{ route('admin.settings.branding') }}">Edit site branding</a>
        <a href="{{ route('admin.settings.navigation', ['group' => 'footer']) }}">Manage footer links</a>
        <a href="{{ route('admin.settings.navigation', ['group' => 'legal']) }}">Manage legal and information links</a>
        <a href="{{ route('admin.settings.navigation', ['group' => 'social']) }}">Manage social profile links</a>
    </div>
    <form method="POST" action="{{ route('admin.settings.footer.reference-links') }}" data-single-submit class="mb-4">
        @csrf
        <button type="submit" class="btn btn-outline-dark" data-loading-text="Adding…">Add reference footer links</button>
        <p class="small text-secondary mt-2 mb-0">Adds missing English and Bengali reference links. Draft pages stay hidden.</p>
    </form>

    <form method="POST" action="{{ route('admin.settings.footer.update') }}" novalidate data-single-submit>
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label for="footer_description" class="form-label fw-semibold">Footer description</label>
            <textarea id="footer_description" name="footer_description" maxlength="240" rows="2" class="form-control @error('footer_description') is-invalid @enderror">{{ old('footer_description', $description) }}</textarea>
            @error('footer_description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="public_email" class="form-label fw-semibold">Public email</label>
            <input id="public_email" name="public_email" type="email" maxlength="190" class="form-control @error('public_email') is-invalid @enderror" value="{{ old('public_email', $email) }}">
            @error('public_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="public_phone" class="form-label fw-semibold">Public phone</label>
            <input id="public_phone" name="public_phone" type="text" maxlength="40" class="form-control @error('public_phone') is-invalid @enderror" value="{{ old('public_phone', $phone) }}">
            @error('public_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="public_address" class="form-label fw-semibold">Public address</label>
            <textarea id="public_address" name="public_address" maxlength="180" rows="3" class="form-control @error('public_address') is-invalid @enderror">{{ old('public_address', $address) }}</textarea>
            @error('public_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-4">
            <label for="copyright_text" class="form-label fw-semibold">Copyright</label>
            <input id="copyright_text" name="copyright_text" type="text" maxlength="180" class="form-control @error('copyright_text') is-invalid @enderror" value="{{ old('copyright_text', $copyright) }}">
            @error('copyright_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-admin-red px-4" data-loading-text="Saving...">Save footer</button>
            <a class="btn btn-outline-dark" href="{{ route('admin.dashboard') }}">Cancel</a>
        </div>
    </form>
</div>
@endsection
