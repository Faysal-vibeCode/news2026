@extends('layouts.admin')

@php($title = match ($section) { 'admin.statistics' => 'Statistics', 'admin.reports' => 'Reports', 'admin.analysis' => 'Analyze Report', default => 'Dashboard' })
@section('title', $title)
@section('workspaceTitle', $title)

@section('content')
<h1 class="visually-hidden">{{ $title }}</h1>
@if (in_array($section, ['admin.dashboard', 'admin.statistics'], true))
<section class="mb-4" aria-labelledby="statistics-heading">
    <h2 class="h5 fw-bold mb-3" id="statistics-heading">Statistics</h2>
    <div class="workspace-stats">
        @foreach (['articles' => ['Total articles','newspaper'], 'published' => ['Published status','circle-check'], 'drafts' => ['Draft articles','pen'], 'categories' => ['Categories','folder-tree'], 'pages' => ['Public pages','file-lines']] as $key => [$label, $icon])
            <dl class="admin-card workspace-stat">
                <dt><i class="fa-solid fa-{{ $icon }} me-1" aria-hidden="true"></i>
                    @if ($key === 'categories' && Gate::allows('categories.manage'))
                    <a href="{{ route('admin.categories.index') }}">{{ $label }}</a>
                    @else
                    {{ $label }}
                    @endif
                </dt>
                <dd id="count-{{ $key }}">{{ $counts[$key] }}</dd>
            </dl>
        @endforeach
    </div>
    @if ($categoryLinks->isNotEmpty())
    <ul class="list-unstyled d-flex flex-wrap gap-3 mt-2 mb-0 small" aria-label="Manage categories">
        @foreach ($categoryLinks as $category)
        <li><a class="d-inline-block py-1 text-break" href="{{ route('admin.categories.edit', $category) }}">{{ $category->default_name }}</a></li>
        @endforeach
    </ul>
    @endif
</section>
@endif

@can('viewAny', \App\Models\Article::class)
@if (in_array($section, ['admin.dashboard', 'admin.reports'], true))
<section class="admin-card p-3 p-lg-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">Recent articles</h2>
        <a href="{{ route('admin.articles.index') }}">All Post</a>
    </div>
    @if ($recent->isEmpty())
    <p class="mb-0">No articles are stored.</p>
    @else
    <div class="table-responsive" tabindex="0" role="region" aria-label="Recent articles">
        <table class="table align-middle mb-0">
            <thead><tr><th scope="col">Headline</th><th scope="col">Status</th><th scope="col">Visibility</th></tr></thead>
            <tbody>
                @foreach ($recent as $row)
                <tr><td>{{ $row['headline'] }}</td><td>{{ ucfirst(str_replace('_', ' ', $row['status'])) }}</td><td>
                    @if ($row['url'])<a href="{{ $row['url'] }}">View</a>@else<span>Not public</span>@endif
                </td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</section>
@endif
@endcan

@if ($section === 'admin.analysis')
<section class="admin-card workspace-analysis p-3 p-lg-4">
    <h2 class="h5 fw-bold">Article status breakdown</h2>
    <p class="text-secondary">Share of {{ $counts['articles'] }} stored articles by editorial status.</p>
    @foreach (\App\Enums\ArticleStatus::cases() as $status)
    @php($count = (int) ($states[$status->value] ?? 0))
    <div class="mb-3">
        <label class="d-flex justify-content-between gap-2" for="distribution-{{ $status->value }}"><span>{{ ucfirst(str_replace('_', ' ', $status->value)) }}</span><span>{{ $count }} · {{ $counts['articles'] ? round(100 * $count / $counts['articles'], 1) : 0 }}%</span></label>
        <meter id="distribution-{{ $status->value }}" min="0" max="{{ max(1, $counts['articles']) }}" value="{{ $count }}"></meter>
    </div>
    @endforeach
</section>
@endif
@endsection
