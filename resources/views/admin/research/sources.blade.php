@extends('layouts.admin')
@section('title', 'Research Sources')
@section('content')
@include('admin.research.nav')
<section class="admin-card p-3 p-lg-4"><h1 class="h4">Research Sources</h1>
<p>Only explicitly approved public feeds may be retrieved. Publisher type and ownership are human assessments, not proof of accuracy. No search tool or external account is enabled.</p>
<a class="btn btn-admin-red mb-3" href="{{ route('admin.research.sources.create') }}">Add Source</a>
<div class="table-responsive" tabindex="0" role="region" aria-label="Registered sources"><table class="table admin-ai-table"><thead><tr><th>Name</th><th>Publisher / ownership</th><th>Approval</th><th>Action</th></tr></thead><tbody>
@forelse($sources as $source)
<tr><td>{{ $source->name }}<br><small>{{ $source->host }}</small></td><td>{{ $source->source_type }} / {{ $source->ownership_group }}</td><td>{{ $source->is_active ? 'Active' : 'Disabled' }}</td><td><a class="btn btn-outline-dark" href="{{ route('admin.research.sources.edit',$source) }}">Edit</a></td></tr>
@empty
<tr><td colspan="4">No approved sources configured.</td></tr>
@endforelse
</tbody></table></div>{{ $sources->links() }}</section>
@endsection
