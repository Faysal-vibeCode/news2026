@extends('layouts.admin')

@section('title', 'Navigation — ' . config('app.name', 'News Web Application'))

@php
$item = $editing;
$type = old('destination_type', $destination['type'] ?? 'route');
$routeKey = old('route_key', $destination['route_key'] ?? 'home');
$categorySlug = old('category_slug', $destination['category_slug'] ?? '');
$externalUrl = old('external_url', $destination['external_url'] ?? '');
$enabled = filter_var(old('is_enabled', $item?->is_enabled ?? true ? '1' : '0'), FILTER_VALIDATE_BOOLEAN);
$newTab = filter_var(old('open_in_new_tab', $item?->open_in_new_tab ? '1' : '0'), FILTER_VALIDATE_BOOLEAN);
$groupValue = old('menu_group', $item?->menu_group ?? ($filters['group'] !== '' ? $filters['group'] : 'header'));
$localeValue = old('locale', $item?->locale ?? 'en');
@endphp

@section('content')
<div class="admin-card p-4 mb-4">
    <h1 class="h4 fw-bold mb-2">{{ $item ? 'Edit navigation item' : 'Add navigation item' }}</h1>
    <p class="small text-secondary mb-4">
        Manage public navigation and social profile links. New tab applies to external links.
    </p>

    <form method="POST" action="{{ $item ? route('admin.settings.navigation.update', $item) : route('admin.settings.navigation.store') }}" novalidate data-single-submit>
        @csrf
        @if ($item)
        @method('PUT')
        @endif

        <div class="mb-3">
            <label for="label" class="form-label fw-semibold">Label</label>
            <input id="label" name="label" type="text" maxlength="80" required class="form-control @error('label') is-invalid @enderror" value="{{ old('label', $item?->label) }}">
            @error('label')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-4">
                <label for="menu_group" class="form-label fw-semibold">Group</label>
                <select id="menu_group" name="menu_group" class="form-select">
                    @foreach (['header' => 'Header', 'footer' => 'Footer', 'legal' => 'Legal', 'social' => 'Social profiles'] as $value => $name)
                    <option value="{{ $value }}" @selected($groupValue===$value)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label for="locale" class="form-label fw-semibold">Locale</label>
                <select id="locale" name="locale" class="form-select">
                    @foreach ($locales as $locale)
                    <option value="{{ $locale->code }}" @selected($localeValue===$locale->code)>{{ $locale->code }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label for="sort_order" class="form-label fw-semibold">Order</label>
                <input id="sort_order" name="sort_order" type="number" min="0" max="9999" class="form-control" value="{{ old('sort_order', $item?->sort_order ?? 0) }}">
            </div>
        </div>

        <fieldset class="border rounded p-3 my-3">
            <legend class="float-none w-auto px-2 fs-6 fw-bold">Destination</legend>
            <div class="mb-3">
                <label for="destination_type" class="form-label fw-semibold">Type</label>
                <select id="destination_type" name="destination_type" class="form-select">
                    <option value="route" @selected($type==='route' )>Public page</option>
                    <option value="category" @selected($type==='category' )>Category</option>
                    <option value="external" @selected($type==='external' )>External URL</option>
                </select>
            </div>
            <div class="mb-3">
                <label for="route_key" class="form-label fw-semibold">Public page</label>
                <select id="route_key" name="route_key" class="form-select @error('route_key') is-invalid @enderror">
                    <option value="">Select</option>
                    @foreach ($routeOptions as $key => $name)
                    <option value="{{ $key }}" @selected($routeKey===$key)>{{ $name }}</option>
                    @endforeach
                </select>
                @error('route_key')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="category_slug" class="form-label fw-semibold">Category</label>
                <select id="category_slug" name="category_slug" class="form-select @error('category_slug') is-invalid @enderror">
                    <option value="">Select</option>
                    @foreach ($categories as $category)
                    <option value="{{ $category->slug }}" @selected($categorySlug===$category->slug)>{{ $category->default_name ?: $category->slug }}</option>
                    @endforeach
                </select>
                @error('category_slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-0">
                <label for="external_url" class="form-label fw-semibold">External URL</label>
                <input id="external_url" name="external_url" type="url" maxlength="500" class="form-control @error('external_url') is-invalid @enderror" value="{{ $externalUrl }}">
                @error('external_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </fieldset>

        <div class="form-check admin-check mb-2">
            <input type="hidden" name="is_enabled" value="0">
            <input class="form-check-input" type="checkbox" id="is_enabled" name="is_enabled" value="1" @checked($enabled)>
            <label class="form-check-label" for="is_enabled">Enabled</label>
        </div>
        <div class="form-check admin-check mb-4">
            <input type="hidden" name="open_in_new_tab" value="0">
            <input class="form-check-input" type="checkbox" id="open_in_new_tab" name="open_in_new_tab" value="1" @checked($newTab)>
            <label class="form-check-label" for="open_in_new_tab">Open in a new tab</label>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-admin-red px-4" data-loading-text="Saving...">{{ $item ? 'Update item' : 'Add item' }}</button>
            <a class="btn btn-outline-dark" href="{{ route('admin.settings.navigation') }}">Cancel</a>
        </div>
    </form>

    @if ($item)
    <form method="POST" action="{{ route('admin.settings.navigation.destroy', $item) }}" class="mt-3" data-single-submit>
        @csrf
        @method('DELETE')
        <div class="form-check admin-check mb-2">
            <input class="form-check-input" type="checkbox" id="confirm-edit" name="confirm" value="delete" required>
            <label class="form-check-label" for="confirm-edit">Confirm delete</label>
        </div>
        <button type="submit" class="btn btn-outline-dark">Delete item</button>
    </form>
    @endif
</div>

<div class="admin-card p-4">
    <h2 class="h5 fw-bold mb-3">Navigation items</h2>
    <form method="GET" action="{{ route('admin.settings.navigation') }}" class="row g-2 align-items-end mb-3">
        <div class="col-12 col-md-4">
            <label for="q" class="form-label">Search</label>
            <input id="q" name="q" type="search" maxlength="80" class="form-control" value="{{ $filters['q'] }}">
        </div>
        <div class="col-6 col-md-2">
            <label for="filter-group" class="form-label">Group</label>
            <select id="filter-group" name="group" class="form-select">
                <option value="">Any</option>
                @foreach (['header', 'footer', 'legal', 'social'] as $value)
                <option value="{{ $value }}" @selected($filters['group']===$value)>{{ $value }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="filter-status" class="form-label">Status</label>
            <select id="filter-status" name="status" class="form-select">
                @foreach (['any' => 'Any', 'enabled' => 'Enabled', 'disabled' => 'Disabled'] as $value => $name)
                <option value="{{ $value }}" @selected($filters['status']===$value)>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="filter-sort" class="form-label">Sort</label>
            <select id="filter-sort" name="sort" class="form-select">
                <option value="sort_order" @selected($filters['sort']==='sort_order' )>Order</option>
                <option value="label" @selected($filters['sort']==='label' )>Label</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <button type="submit" class="btn btn-outline-dark w-100">Search</button>
        </div>
    </form>

    @if ($items->isEmpty())
    <p class="mb-0">No navigation items match this search.</p>
    @else
    <div class="admin-table-wrap" role="region" aria-label="Navigation items" tabindex="0">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Label</th>
                    <th scope="col">Group</th>
                    <th scope="col">Destination</th>
                    <th scope="col">Status</th>
                    <th scope="col">Order</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $row)
                @php
                $href = \App\Support\PublicNavigation::resolveHref($row->route_key, $row->url);
                @endphp
                <tr>
                    <td>{{ $row->label }}</td>
                    <td>{{ $row->menu_group }}</td>
                    <td>{{ $row->route_key ?: ($row->url ?: '—') }}</td>
                    <td>{{ $row->is_enabled ? 'Enabled' : 'Disabled' }}</td>
                    <td>{{ $row->sort_order }}</td>
                    <td>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <a href="{{ route('admin.settings.navigation.edit', $row) }}">Edit</a>
                            @if ($href)
                            <a href="{{ $href }}">View</a>
                            @endif
                            <form method="POST" action="{{ route('admin.settings.navigation.destroy', $row) }}" class="d-flex flex-wrap gap-2 align-items-center m-0" data-single-submit>
                                @csrf
                                @method('DELETE')
                                <label class="form-check admin-check m-0">
                                    <input class="form-check-input" type="checkbox" name="confirm" value="delete" required>
                                    <span class="form-check-label">Confirm delete</span>
                                </label>
                                <button type="submit" class="btn btn-outline-dark btn-sm">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $items->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
