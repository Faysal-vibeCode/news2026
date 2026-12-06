@extends('layouts.admin')

@section('title', 'Global Language')
@section('workspaceTitle', 'Settings')

@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">Global Language</h1>
    <form method="POST" action="{{ route('admin.settings.language.update') }}" data-single-submit>
        @csrf @method('PUT')
        <div class="mb-3">
            <label class="form-label" for="default-locale">Default language for public news pages</label>
            <select class="form-select" id="default-locale" name="locale" required>
                @forelse ($locales as $locale)
                <option value="{{ $locale->code }}" @selected(old('locale', $locales->firstWhere('is_default', true)?->code) === $locale->code)>{{ $locale->native_name }}</option>
                @empty
                <option value="">No active languages</option>
                @endforelse
            </select>
        </div>
        <button type="submit" class="btn btn-admin-red" @disabled($locales->isEmpty())>Save Language</button>
    </form>
</section>
@endsection
