@extends('layouts.admin')
@section('title', 'New Research')
@section('content')
@include('admin.research.nav')
<section class="admin-card p-3 p-lg-4"><h1 class="h4">New Research</h1>
<p>{{ $simulated ? 'TEST ONLY: isolated synthetic feed responses.' : ($enabled ? 'Public retrieval enabled for approved sources.' : 'Public retrieval disabled. Configure RESEARCH_RETRIEVAL_ENABLED before an authorized public-source request.') }}</p>
<p>Retrieve up to four approved feeds for manual selection of relevant evidence. The topic labels this research; it is not a paid search query. No AI request or article publication occurs.</p>
<form method="POST" action="{{ route('admin.research.store') }}" data-single-submit>@csrf
<input name="request_token" type="hidden" value="{{ old('request_token',$token) }}">
<x-cms.field name="topic" label="Research topic" max="500" :required="true" />
<x-cms.field name="planned_for" label="Planned draft date (Asia/Dhaka)" type="date" :value="$plannedFor" />
<label for="research-locale" class="form-label">Language</label><select id="research-locale" name="locale" class="form-select mb-3">@foreach($locales as $locale)<option value="{{ $locale->code }}" @selected(old('locale','en') === $locale->code)>{{ $locale->native_name }}</option>@endforeach</select>
<fieldset class="border rounded p-3 mb-3"><legend class="float-none w-auto fs-6 px-2">Approved feeds (maximum four)</legend>
@forelse($sources as $source)
<label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="source_ids[]" value="{{ $source->id }}" @checked(in_array($source->id,old('source_ids',[])))><span>{{ $source->name }} — {{ $source->host }}</span></label>
@empty
<p>No active approved sources. Add a source before requesting research.</p>
@endforelse
</fieldset>
<label class="form-check admin-check"><input class="form-check-input" name="confirm" type="checkbox" value="yes" required><span>I authorize public retrieval from the selected approved feeds</span></label>
<button class="btn btn-admin-red" type="submit" @disabled(! $enabled || $sources->isEmpty())>Retrieve Evidence</button></form></section>
@endsection
