@extends('layouts.admin')
@section('title', 'Advertising inventory')
@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">Advertising inventory</h1>
    @include('admin.advertising.nav')
    <form method="get" action="{{ route('admin.ads.index') }}" class="row g-2 align-items-end mb-3">
        @foreach ([
            'provider' => \App\Services\Advertising\AdRegistry::PROVIDERS,
            'placement' => \App\Services\Advertising\AdRegistry::PLACEMENTS,
            'status' => ['on' => 'Enabled', 'off' => 'Disabled', 'archived' => 'Archived'],
        ] as $field => $options)
            <div class="col-12 col-sm">
                <label class="form-label" for="ad-filter-{{ $field }}">{{ ucfirst($field) }}</label>
                <select class="form-select" id="ad-filter-{{ $field }}" name="{{ $field }}">
                    <option value="">All</option>
                    @foreach ($options as $value => $label)
                        <option value="{{ $value }}" @selected(($filters[$field] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <div class="col-auto"><button class="btn btn-dark" type="submit">Filter</button></div>
        <div class="col-auto"><a class="btn btn-outline-dark" href="{{ route('admin.ads.index') }}">Clear</a></div>
    </form>
    <div class="table-responsive" role="region" aria-label="Advertisement inventory" tabindex="0">
        <table class="table align-middle">
            <caption class="visually-hidden">Advertisement configurations</caption>
            <thead><tr><th scope="col">Advertisement</th><th scope="col">Provider and placement</th><th scope="col">Inventory switch</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                @forelse ($ads as $ad)
                    <tr>
                        <th scope="row">{{ $ad->name ?? 'Legacy configuration' }} <span class="fw-normal">#{{ $ad->id }}</span></th>
                        <td>{{ \App\Services\Advertising\AdRegistry::PROVIDERS[$ad->provider_key] ?? 'Legacy provider' }}<br>{{ \App\Services\Advertising\AdRegistry::PLACEMENTS[$ad->placement->placement_key] ?? 'Reserved placement' }}</td>
                        <td>{{ $ad->archived_at ? 'Archived' : ($ad->is_active ? 'Enabled' : 'Disabled') }}</td>
                        <td>
                            <a href="{{ route('admin.ads.preview', $ad) }}">Preview<span class="visually-hidden"> advertisement {{ $ad->id }}</span></a>
                            @unless ($ad->archived_at)
                                <a class="ms-2" href="{{ route('admin.ads.edit', $ad) }}">Edit<span class="visually-hidden"> advertisement {{ $ad->id }}</span></a>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">No advertisements match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $ads->links() }}
</section>
@endsection
