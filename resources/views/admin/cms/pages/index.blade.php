@extends('layouts.admin')
@section('title', 'Pages & Legal — '.config('app.name'))
@section('content')
<section class="admin-card p-3 p-lg-4"><div class="d-flex flex-wrap justify-content-between gap-2 mb-3"><h1 class="h4">Pages &amp; Legal</h1><a class="btn btn-admin-red" href="{{ route('admin.pages.create') }}">Create Page</a></div>
    @if ($policyDrafts !== [])
        <nav aria-label="Policy drafts" class="d-flex flex-wrap gap-2 mb-3">
            @foreach ($policyDrafts as $policy)
                <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.pages.create', ['policy' => $policy]) }}">Draft: {{ __('footer.policies_drafts.'.$policy) }}</a>
            @endforeach
        </nav>
    @endif
    <form method="GET" class="row g-2 mb-3"><div class="col-12 col-lg-6"><x-cms.field name="q" label="Search route key" :value="$filters['q'] ?? ''" max="120" /></div><div class="col-12 col-lg-6"><label for="page-status" class="form-label">Public status</label><select id="page-status" name="status" class="form-select">@foreach (['' => 'Any', 'draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div><div class="col-12"><button type="submit" class="btn btn-outline-dark">Filter</button></div></form>
    <div class="admin-table-wrap" role="region" aria-label="Page list" tabindex="0"><table class="table align-middle"><thead><tr><th scope="col">Page</th><th scope="col">Group</th><th scope="col">Public / Working state</th><th scope="col">Management</th></tr></thead><tbody>
    @forelse ($pages as $row)<tr><td>{{ collect($row->currentRevision?->config_snapshot_json['translations'] ?? [])->first()['title'] ?? ($row->translations->first()?->title ?: $row->route_key) }}<br><small>{{ $row->route_key }}{{ $row->is_system_mandatory ? ' · Mandatory' : '' }}</small></td><td>{{ $row->page_group }}</td><td>{{ $row->status->value }} / {{ $row->currentRevision?->config_snapshot_json['status'] ?? $row->status->value }}</td><td>
        @if ($row->page_group !== 'system_template' || in_array($row->route_key, \App\Services\PageCmsService::EDITABLE_SYSTEM))<a class="btn btn-sm btn-outline-dark" href="{{ route('admin.pages.edit', $row) }}">Edit</a>
        @elseif ($row->route_key === 'category') @can('categories.manage')<a href="{{ route('admin.categories.index') }}">Category editor</a>@endcan
        @elseif (in_array($row->route_key, ['news.detail', 'blog.detail'])) @can('viewAny', \App\Models\Article::class)<a href="{{ route('admin.articles.index') }}">Article editor</a>@endcan
        @elseif ($row->route_key === 'rss')<a href="{{ route('seo.feed') }}">View generated RSS feed</a>@endif
    </td></tr>@empty<tr><td colspan="4">No pages match these filters.</td></tr>@endforelse
    </tbody></table></div>{{ $pages->links('pagination::bootstrap-5') }}
</section>
@endsection
