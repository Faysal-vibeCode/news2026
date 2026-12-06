@extends('layouts.admin')
@section('title', 'Research Room')
@section('workspaceTitle', 'Research Room')
@section('content')
@include('admin.research.nav')
<section class="admin-card p-3 p-lg-4"><h1 class="h4">Research Room</h1>
<form method="GET" class="d-flex flex-wrap gap-2 mb-3"><label class="visually-hidden" for="research-status">Status</label><select id="research-status" class="form-select w-auto" name="status"><option value="">All statuses</option>@foreach(['queued','processing','completed','failed','cancelled'] as $value)<option value="{{ $value }}" @selected($status === $value)>{{ ucfirst($value) }}</option>@endforeach</select><button class="btn btn-outline-dark">Filter</button></form>
<div class="table-responsive" tabindex="0" role="region" aria-label="Research requests"><table class="table admin-ai-table"><thead><tr><th>Request</th><th>Status</th><th>Created (UTC)</th><th>Action</th></tr></thead><tbody>
@forelse($runs as $run)
<tr><td>#{{ $run->id }} {{ $run->topic }}@if ($run->report_json['planned_for'] ?? null)<div class="small text-secondary">Planned for {{ $run->report_json['planned_for'] }}</div>@endif</td><td>{{ $run->status }}</td><td>{{ $run->created_at->utc()->format('Y-m-d H:i') }}</td><td><a class="btn btn-outline-dark" href="{{ route('admin.research.show',$run) }}">Review</a></td></tr>
@empty
<tr><td colspan="4">No research requests found.</td></tr>
@endforelse
</tbody></table></div>{{ $runs->links() }}</section>
@endsection
