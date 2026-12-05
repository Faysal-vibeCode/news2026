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
            <dt class="mb-0">Categories</dt>
            <dd class="mb-0" id="count-categories">{{ $counts['categories'] }}</dd>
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

<div class="admin-card p-4 mb-4">
    <h2 class="h5 fw-bold mb-3">Quick actions</h2>
    <div class="d-flex flex-wrap gap-2">
        @can('settings.manage')
        <a class="btn btn-admin-nav w-auto" href="{{ route('admin.settings.branding') }}">Branding</a>
        <a class="btn btn-admin-nav w-auto" href="{{ route('admin.settings.navigation') }}">Navigation</a>
        <a class="btn btn-admin-nav w-auto" href="{{ route('admin.settings.homepage') }}">Homepage</a>
        <a class="btn btn-admin-nav w-auto" href="{{ route('admin.settings.footer') }}">Footer</a>
        <a class="btn btn-admin-nav w-auto" href="{{ route('admin.settings.seo') }}">SEO</a>
        @endcan
        <a class="btn btn-admin-nav w-auto" href="{{ route('admin.password.edit') }}">Password Security</a>
        <a class="btn btn-admin-nav w-auto" href="{{ route('home') }}">Public Homepage</a>
    </div>
</div>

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