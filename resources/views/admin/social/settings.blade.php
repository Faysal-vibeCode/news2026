@extends('layouts.admin')
@section('title', 'Social distribution settings')
@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">Social distribution settings</h1>
    @include('admin.social.nav')
    <p>Master switch: <strong>{{ $settings['enabled'] ? 'ON' : 'OFF' }}</strong>. Changes apply to newly eligible publication events. Delivery limits count attempts in UTC.</p>
    <form method="POST" action="{{ route('admin.social.settings.save') }}">
        @csrf @method('PUT')
        <input type="hidden" name="version" value="{{ $settings['version'] }}">
        <input type="hidden" name="enabled" value="0">
        <label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="enabled" value="1" @checked(old('enabled', $settings['enabled']))> Enable automatic social distribution</label>
        <fieldset class="mb-3"><legend class="h6">Platforms</legend>
            @foreach ($platforms as $key => $label)
                <label class="form-check"><input class="form-check-input" type="checkbox" name="platforms[]" value="{{ $key }}" @checked(in_array($key, old('platforms', $settings['platforms']), true))> {{ $label }}{{ $transport->enabled($key) ? '' : ' (transport disabled)' }}</label>
            @endforeach
        </fieldset>
        <fieldset class="mb-3"><legend class="h6">Eligible categories</legend>
            @foreach ($categories as $category)
                <label class="form-check"><input class="form-check-input" type="checkbox" name="categories[]" value="{{ $category->id }}" @checked(in_array($category->id, old('categories', $settings['categories'])))> {{ $category->default_name }}</label>
            @endforeach
        </fieldset>
        <fieldset class="mb-3"><legend class="h6">Eligible languages</legend>
            @foreach ($locales as $locale)
                <label class="form-check"><input class="form-check-input" type="checkbox" name="locales[]" value="{{ $locale->code }}" @checked(in_array($locale->code, old('locales', $settings['locales']), true))> {{ $locale->native_name }}</label>
            @endforeach
        </fieldset>
        <div class="row g-3 mb-3">
            @foreach (['delay_minutes' => 'Delay in minutes', 'daily_limit' => 'Daily attempt limit', 'account_daily_limit' => 'Daily per-destination limit', 'max_concurrent' => 'Maximum concurrent sends'] as $key => $label)
                <div class="col-12 col-md-6"><label class="form-label" for="social-{{ $key }}">{{ $label }}</label><input class="form-control" required id="social-{{ $key }}" type="number" min="0" name="{{ $key }}" value="{{ old($key, $settings[$key]) }}"></div>
            @endforeach
            <div class="col-12 col-md-4"><label for="social-window-start" class="form-label">Window start (optional)</label><input class="form-control" id="social-window-start" type="time" name="window_start" value="{{ old('window_start', $settings['window_start']) }}"></div>
            <div class="col-12 col-md-4"><label for="social-window-end" class="form-label">Window end (optional)</label><input class="form-control" id="social-window-end" type="time" name="window_end" value="{{ old('window_end', $settings['window_end']) }}"></div>
            <div class="col-12 col-md-4"><label for="social-timezone" class="form-label">Posting window timezone</label><input class="form-control" id="social-timezone" name="timezone" required value="{{ old('timezone', $settings['timezone']) }}"></div>
        </div>
        @can('articles.publish')
            <label class="form-check mb-2"><input type="checkbox" class="form-check-input" name="confirm" value="yes" required> Apply these settings and limits</label>
            <button class="btn btn-admin-red" type="submit">Save distribution settings</button>
        @endcan
    </form>
</section>
@endsection
