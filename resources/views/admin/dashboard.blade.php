@extends('layouts.admin')

@section('title', 'Overview — ' . config('app.name', 'News Web Application'))

@section('content')
<div class="admin-card p-4 mb-4">
    <h1 class="h4 fw-bold mb-2">Overview</h1>
    <p class="small text-secondary mb-4">Stored records only. Published status is not the same as publicly visible.</p>

    <dl class="row mb-0">
        <div class="admin-list-row col-12 d-flex flex-wrap justify-content-between gap-2">
            <dt class="mb-0">Total articles</dt>
            <dd class="mb-0" id="count-articles">{{ $counts['articles'] }}</dd>
        </div>
        <div class="admin-list-row col-12 d-flex flex-wrap justify-content-between gap-2">
            <dt class="mb-0">Published status</dt>
            <dd class="mb-0" id="count-published">{{ $counts['published'] }}</dd>
        </div>
        <div class="admin-list-row col-12 d-flex flex-wrap justify-content-between gap-2">
            <dt class="mb-0">Draft articles</dt>
            <dd class="mb-0" id="count-drafts">{{ $counts['drafts'] }}</dd>
        </div>
        <div class="admin-list-row col-12 d-flex flex-wrap justify-content-between gap-2">
            <dt class="mb-0">
                @can('categories.manage')
                <a href="{{ route('admin.categories.index') }}">Categories</a>
                @else
                Categories
                @endcan
            </dt>
            <dd class="mb-0" id="count-categories">{{ $counts['categories'] }}</dd>
            @if ($categoryLinks->isNotEmpty())
            <dd class="w-100 mb-0">
                <ul class="list-unstyled d-flex flex-wrap gap-3 mb-0" aria-label="Manage categories">
                    @foreach ($categoryLinks as $category)
                    <li><a class="d-inline-block py-1 text-break" href="{{ route('admin.categories.edit', $category) }}">{{ $category->default_name }}</a></li>
                    @endforeach
                </ul>
            </dd>
            @endif
        </div>
        <div class="admin-list-row col-12 d-flex flex-wrap justify-content-between gap-2">
            <dt class="mb-0">Public pages</dt>
            <dd class="mb-0" id="count-pages">{{ $counts['pages'] }}</dd>
        </div>
    </dl>
</div>

<div class="admin-card p-4 mb-4">
    <h2 class="h5 fw-bold mb-3">Recent articles</h2>
    @if ($recent->isEmpty())
    <p class="mb-0">No articles are stored.</p>
    @else
    <div class="admin-table-wrap" role="region" aria-label="Recent news and blog" tabindex="0">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th scope="col">Headline</th>
                    <th scope="col">Status</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($recent as $row)
                <tr>
                    <td>{{ $row['headline'] }}</td>
                    <td>{{ $row['status'] }}</td>
                    <td>
                        @if ($row['view_url'])
                        <a href="{{ $row['view_url'] }}">View</a>
                        @else
                        <span>Not public</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

@can('ai.manage')
<div class="admin-card p-4 mb-4">
    <h2 class="h5 mb-3">AI connections</h2>
    @forelse ($providers as $provider)
    <div class="admin-list-row d-flex flex-wrap justify-content-between gap-2">
        <a href="{{ route('admin.ai.providers.edit', $provider) }}">{{ $provider->display_name }}</a>
        <span class="text-break">{{ app(\App\Services\Ai\ProviderConfiguration::class)->status($provider) }}{{ $provider->is_active ? '' : ' / disabled' }}</span>
    </div>
    @empty
    <p class="mb-0">No configured AI providers.</p>
    @endforelse
</div>
@endcan

<div class="admin-card p-4">
    <h2 class="h5 fw-bold mb-3">Account</h2>
    <div class="admin-list-row d-flex flex-wrap justify-content-between gap-2">
        <strong>Signed-in account</strong>
        <span>{{ $user->name }} ({{ $user->email }})</span>
    </div>
    <div class="admin-list-row d-flex flex-wrap justify-content-between gap-2">
        <strong>Roles</strong>
        <span>{{ $user->roles->pluck('name')->implode(', ') ?: 'None' }}</span>
    </div>
</div>
@endsection
