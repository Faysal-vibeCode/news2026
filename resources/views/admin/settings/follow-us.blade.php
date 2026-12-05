@extends('layouts.admin')
@section('title', 'Follow Us')
@section('content')
<section class="admin-card p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between gap-2">
        <h1 class="h4">Footer / Follow Us</h1>
        <a href="{{ route('admin.settings.footer') }}">Footer settings</a>
    </div>
    <form method="POST" action="{{ $editing ? route('admin.settings.footer.follow-us.update', $editing) : route('admin.settings.footer.follow-us.store') }}" data-single-submit>
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-12 col-lg-6">
                <label for="follow-platform" class="form-label">Platform and icon</label>
                <select id="follow-platform" name="platform" class="form-select" required>
                    <option value="">Choose a platform</option>
                    @foreach (\App\Support\PublicSocialProfile::PLATFORMS as $key => $platform)
                        <option value="{{ $key }}" @selected(old('platform', \App\Support\PublicSocialProfile::platform($editing?->url ?? '')) === $key)>{{ $platform[0] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-6">
                <label for="follow-url" class="form-label">Public profile URL</label>
                <input id="follow-url" name="external_url" type="url" class="form-control" maxlength="500" value="{{ old('external_url', $editing?->url) }}" required>
            </div>
            <div class="col-12 col-lg-6">
                <label for="follow-label" class="form-label">Accessible label</label>
                <input id="follow-label" name="label" class="form-control" maxlength="80" value="{{ old('label', $editing?->label) }}" required>
            </div>
            <div class="col-6 col-lg-3">
                <label for="follow-locale" class="form-label">Language</label>
                <select id="follow-locale" name="locale" class="form-select">
                    @foreach ($locales as $locale)
                        <option value="{{ $locale->code }}" @selected(old('locale', $editing?->locale ?? 'en') === $locale->code)>{{ $locale->native_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-3">
                <label for="follow-order" class="form-label">Display order</label>
                <input id="follow-order" name="sort_order" type="number" min="0" max="9999" class="form-control" value="{{ old('sort_order', $editing?->sort_order ?? 0) }}">
            </div>
        </div>
        <div class="d-flex flex-wrap gap-3 my-3">
            <x-cms.check name="is_enabled" label="Enabled" :value="$editing?->is_enabled ?? true" />
            <x-cms.check name="open_in_new_tab" label="Open in a new tab" :value="$editing?->open_in_new_tab ?? true" />
        </div>
        <button class="btn btn-admin-red" type="submit">{{ $editing ? 'Save Profile' : 'Add Profile' }}</button>
        @if ($editing)<a href="{{ route('admin.settings.footer.follow-us') }}" class="btn btn-outline-dark">Cancel</a>@endif
    </form>
</section>

<section class="admin-card p-3 p-lg-4">
    <h2 class="h5">Profile links</h2>
    @forelse ($items as $item)
        @php($key = \App\Support\PublicSocialProfile::platform($item->url ?? ''))
        <div class="admin-list-row d-flex flex-wrap justify-content-between gap-2">
            <div class="text-break">
                <strong>{{ $item->label }}</strong>
                <span class="small text-secondary">{{ $item->locale }} · {{ $item->sort_order }} · {{ $item->is_enabled ? 'Enabled' : 'Disabled' }}</span><br>
                <small>{{ $item->url }}</small>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if ($key)
                    <a class="btn btn-sm btn-outline-dark" href="{{ $item->url }}" aria-label="Preview {{ $item->label }}" target="_blank" rel="noopener noreferrer">
                        <span aria-hidden="true" class="social-platform-icon">{{ \App\Support\PublicSocialProfile::PLATFORMS[$key][1] }}</span> Preview
                    </a>
                @endif
                <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.settings.footer.follow-us.edit', $item) }}">Edit</a>
                <form method="POST" action="{{ route('admin.settings.footer.follow-us.destroy', $item) }}" class="d-flex flex-wrap align-items-center gap-2" data-single-submit>
                    @csrf @method('DELETE')
                    <label class="form-check admin-check m-0"><input type="checkbox" name="confirm" value="delete" class="form-check-input" required><span class="form-check-label">Confirm deletion</span></label>
                    <button type="submit" class="btn btn-sm btn-outline-dark">Delete</button>
                </form>
            </div>
        </div>
    @empty
        <p class="mb-0">No public profiles configured.</p>
    @endforelse
    {{ $items->links('pagination::bootstrap-5') }}
</section>
@endsection
