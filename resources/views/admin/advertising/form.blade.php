@extends('layouts.admin')
@section('title', $ad->exists ? 'Edit advertisement' : 'New advertisement')
@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">{{ $ad->exists ? 'Edit advertisement' : 'New advertisement' }}</h1>
    @include('admin.advertising.nav')
    @php
        $config = $ad->safe_config_json ?? [];
        $routes = \App\Services\Advertising\AdRegistry::PAGES;
        $timezone = config('advertising.schedule_timezone');
    @endphp
    @if ($ad->archived_at)
        <p>This advertisement is archived. <a href="{{ route('admin.ads.preview', $ad) }}">Preview the saved configuration</a>.</p>
    @else
        <form action="{{ $ad->exists ? route('admin.ads.update', $ad) : route('admin.ads.store') }}" method="post" class="row g-3" data-ad-editor>
            @csrf
            @if ($ad->exists)
                @method('PUT')
                <input type="hidden" name="lock_version" value="{{ $ad->lock_version }}">
            @endif
            <label class="col-12 col-lg-6">Name<input class="form-control" name="name" required maxlength="120" value="{{ old('name', $ad->name) }}"></label>
            <div class="col-12 col-lg-6">
                <label for="ad-provider">Provider</label>
                <select class="form-select" id="ad-provider" name="provider_key" data-ad-provider>
                    @foreach (\App\Services\Advertising\AdRegistry::PROVIDERS as $key => $label)
                        <option value="{{ $key }}" @selected(old('provider_key', $ad->provider_key) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-6">
                <label for="ad-placement">Placement</label>
                <select class="form-select" id="ad-placement" name="ad_placement_id" required>
                    <option value="">Choose a placement</option>
                    @foreach ($placements as $placement)
                        <option value="{{ $placement->id }}" @selected((string) old('ad_placement_id', $ad->ad_placement_id) === (string) $placement->id)>{{ \App\Services\Advertising\AdRegistry::PLACEMENTS[$placement->placement_key] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-6">
                <label for="ad-device">Device</label>
                <select class="form-select" id="ad-device" name="device_visibility">
                    @foreach (['all', ...\App\Services\Advertising\AdRegistry::DEVICES] as $device)
                        <option value="{{ $device }}" @selected(old('device_visibility', $ad->device_visibility ?? 'all') === $device)>{{ ucfirst($device) }}</option>
                    @endforeach
                </select>
            </div>
            <fieldset class="col-12" data-ad-fields="direct">
                <legend class="h6">Sponsorship creative</legend>
                <div class="row g-2">
                    <label class="col-12 col-lg-6">Sponsor name<input class="form-control" name="sponsor" maxlength="100" value="{{ old('sponsor', $config['sponsor'] ?? '') }}"></label>
                    <label class="col-12 col-lg-6">Public HTTPS destination<input class="form-control" type="url" name="destination" maxlength="1000" value="{{ old('destination', $config['destination'] ?? '') }}"></label>
                    <label class="col-12 col-lg-6">Image ID
                        <input class="form-control" type="number" name="creative_media_id" min="1" value="{{ old('creative_media_id', $ad->creative_media_id) }}" aria-describedby="ad-creative-help">
                    </label>
                    <p class="small mb-0" id="ad-creative-help">{{ $creative ? $creative->original_filename.'. ' : '' }}Use a public, rights-cleared JPEG, PNG or WebP with alt text.
                        @can('media.manage')<a href="{{ route('admin.media.create') }}" target="_blank" rel="noopener">Upload image</a>@endcan
                    </p>
                </div>
            </fieldset>
            <fieldset class="col-12" data-ad-fields="adsense">
                <legend class="h6">Responsive AdSense display unit</legend>
                <p class="small mb-2">Publisher {{ $publisher ?? 'pending configuration' }}. <a href="{{ route('admin.ads.controls') }}">Advertising controls</a></p>
                <label class="d-block mb-2">AdSense unit ID<input class="form-control" inputmode="numeric" name="unit" maxlength="20" value="{{ old('unit', $ad->slot_identifier) }}"></label>
                <label class="d-block">Import responsive code (optional)<textarea class="form-control font-monospace" name="snippet" rows="4" maxlength="3000" spellcheck="false"></textarea></label>
                <p class="form-text mb-0">Import accepts the supported Google template and saves its identifiers.</p>
            </fieldset>
            <fieldset class="col-12">
                <legend class="h6">Public page targets</legend>
                <div class="d-flex flex-wrap gap-3">
                    @foreach ($routes as $key => $label)
                        <label class="form-check"><input class="form-check-input" type="checkbox" name="pages[]" value="{{ $key }}" @checked(in_array($key, (array) old('pages', $config['pages'] ?? []), true))> {{ $label }}</label>
                    @endforeach
                </div>
            </fieldset>
            <div class="col-12 col-lg-6">
                <label for="ad-category">Category</label>
                <select class="form-select" id="ad-category" name="category_id">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $config['category_id'] ?? '') === (string) $category->id)>{{ $category->default_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-6">
                <label for="ad-locale">Language</label>
                <select class="form-select" id="ad-locale" name="locale">
                    <option value="">All languages</option>
                    @foreach ($locales as $code)
                        <option value="{{ $code }}" @selected(old('locale', $config['locale'] ?? '') === $code)>{{ $code }}</option>
                    @endforeach
                </select>
            </div>
            <label class="col-12 col-lg-6">Starts ({{ $timezone }})<input class="form-control" type="datetime-local" name="starts_at" value="{{ old('starts_at', $ad->starts_at?->copy()->timezone($timezone)->format('Y-m-d\TH:i')) }}"></label>
            <label class="col-12 col-lg-6">Ends ({{ $timezone }})<input class="form-control" type="datetime-local" name="ends_at" value="{{ old('ends_at', $ad->ends_at?->copy()->timezone($timezone)->format('Y-m-d\TH:i')) }}"></label>
            <label class="col-12 col-lg-6">Priority<input class="form-control" type="number" required min="0" max="1000" name="priority" value="{{ old('priority', $ad->priority ?? 0) }}"></label>
            <div class="col-12">
                <input type="hidden" name="is_active" value="0">
                <label class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $ad->is_active))> Enable advertisement</label>
            </div>
            <div class="col-12 d-flex align-items-center flex-wrap gap-2">
                <button class="btn btn-admin-red" type="submit">Save advertisement</button>
                <a class="btn btn-outline-dark" href="{{ route('admin.ads.index') }}">Back to inventory</a>
                @if ($ad->exists)<a class="btn btn-outline-dark" href="{{ route('admin.ads.preview', $ad) }}">Preview</a>@endif
            </div>
        </form>
        @if ($ad->exists)
            <form method="post" action="{{ route('admin.ads.archive', $ad) }}" class="border-top mt-4 pt-3">
                @csrf
                <input type="hidden" name="lock_version" value="{{ $ad->lock_version }}">
                <label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="confirm" value="1" required> Confirm archive. The record and its creative reference will be retained.</label>
                <button class="btn btn-outline-danger" type="submit">Archive advertisement</button>
            </form>
        @endif
        <script defer src="{{ asset('assets/js/advertising-admin.js') }}"></script>
    @endif
</section>
@endsection
