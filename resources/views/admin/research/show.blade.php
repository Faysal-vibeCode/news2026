@extends('layouts.admin')
@section('title', 'Research Review')
@section('content')
@include('admin.research.nav')
<section class="admin-card p-3 p-lg-4 admin-ai-detail"><h1 class="h4">Research #{{ $research->id }}: {{ $research->topic }}</h1>
<p><strong>Status:</strong> {{ $research->status }} · <strong>Decision:</strong> {{ str_replace('_',' ',$decision) }}</p>
<p>Retrieval, human labels and AI opinions do not independently establish truth. Ready for editorial means the recorded evidence meets application gates; manual CMS verification and approval are still required.</p>
@if($research->error_category)<p class="alert alert-danger">{{ $research->error_category }}</p>@endif
<a class="btn btn-outline-dark mb-3" href="{{ route('admin.research.show',$research) }}">Refresh Research Status</a>
@if($research->status === 'queued')
<form method="POST" action="{{ route('admin.research.cancel',$research) }}">@csrf<input type="hidden" name="version" value="{{ $research->lock_version }}"><label class="form-check admin-check"><input class="form-check-input" type="checkbox" name="confirm" value="yes" required><span>Cancel this queued request</span></label><button class="btn btn-outline-dark">Cancel Research</button></form>
@endif
<h2 class="h5 mt-3">Retrieved evidence</h2>
@forelse($research->evidence as $evidence)
<article class="border rounded p-3 mb-3"><h3 class="h6">#{{ $evidence->id }} {{ $evidence->title }}</h3><p>{{ $evidence->excerpt }}</p><p class="small">{{ $evidence->provenance_json['name'] }} · {{ $evidence->provenance_json['source_type'] }} · Owner: {{ $evidence->provenance_json['ownership_group'] }} · {{ ($evidence->provenance_json['simulated'] ?? false) ? 'SYNTHETIC FIXTURE' : 'Actual public retrieval' }}</p><a href="{{ $evidence->url }}" target="_blank" rel="noopener noreferrer">{{ $evidence->url }}</a><p class="small mt-2">Published: {{ $evidence->published_at?->utc()->toIso8601String() ?? 'Missing or invalid' }} · Updated: {{ $evidence->updated_source_at?->utc()->toIso8601String() ?? 'Not reported' }} · Retrieved: {{ $evidence->retrieved_at->utc()->toIso8601String() }}</p><p class="small">Flags: {{ implode(', ',$evidence->flags_json) ?: 'None detected' }} · Duplicate candidates: {{ implode(', ',$evidence->provenance_json['duplicate_evidence_ids'] ?? []) ?: 'None detected' }}</p><details><summary>Integrity and provenance</summary><p>Excerpt SHA256: {{ $evidence->content_hash }}</p><p>Response SHA256: {{ $evidence->provenance_json['response_hash'] }}</p><p>Declared origin: {{ $evidence->provenance_json['declared_origin'] ?: 'Not reported' }}</p></details></article>
@empty
<p>No evidence stored. No claims are verified.</p>
@endforelse
<h2 class="h5">Human claim assessments</h2>
@forelse($research->claims as $claim)
<article class="border rounded p-3 mb-3"><h3 class="h6">Claim #{{ $claim->id }} {{ $claim->is_active ? '' : '(retired)' }}</h3><p>{{ $claim->claim_text }}</p><p>{{ $claim->review_notes }}</p><p>Event: {{ $claim->event_at?->toIso8601String() ?? 'Unknown' }} · Date checked: {{ $claim->event_date_confirmed ? 'Yes' : 'No' }}</p>
@foreach($claim->evidence as $item)<blockquote class="border-start ps-3"><p>{{ $item->pivot->quote }}</p><footer>#{{ $item->id }} · {{ $item->pivot->stance }}</footer></blockquote>@endforeach
@if($claim->is_active)
<details><summary>Retire an incorrect assessment</summary><form method="POST" action="{{ route('admin.research.retire',[$research,$claim]) }}">@csrf<input type="hidden" name="version" value="{{ $research->lock_version }}"><label class="form-label" for="retire-{{ $claim->id }}">Reason (retained in audit history)</label><input id="retire-{{ $claim->id }}" class="form-control" name="notes" maxlength="2000" required><label class="form-check admin-check"><input class="form-check-input" type="checkbox" name="confirm" value="yes" required><span>Retain this assessment as retired history</span></label><button class="btn btn-outline-dark">Retire Claim</button></form></details>
@endif
</article>
@empty
<p>No human claim assessment recorded.</p>
@endforelse
@if($research->status === 'completed' && $research->evidence->isNotEmpty())
<h2 class="h5">Record an individual claim</h2><form method="POST" action="{{ route('admin.research.claim',$research) }}" data-single-submit>@csrf<input type="hidden" name="version" value="{{ $research->lock_version }}">
<x-cms.field name="claim_text" label="Individual factual claim" max="1000" :required="true" />
<x-cms.field name="event_at" label="Event date/time with timezone (separate from publication date)" max="100" />
<input type="hidden" name="event_date_confirmed" value="0"><label class="form-check admin-check"><input class="form-check-input" type="checkbox" name="event_date_confirmed" value="1"><span>I checked the event date against the cited evidence</span></label>
<x-cms.field name="review_notes" label="Human verification findings and remaining uncertainty" max="2000" :required="true" />
<div data-repeat-list="research-link" data-next-index="0"></div><template data-repeat-template="research-link">@include('admin.research.link',['index'=>'__INDEX__'])</template><button class="btn btn-outline-dark mb-3" type="button" data-repeat-add="research-link">Add Evidence Link</button>
<label class="form-check admin-check"><input class="form-check-input" type="checkbox" name="confirm" value="yes" required><span>I inspected each cited excerpt and recorded support or contradiction accurately</span></label><button class="btn btn-admin-red">Record Claim Assessment</button></form>
<h2 class="h5 mt-4">Advisory AI review</h2><p>Live AI remains separately gated. Secondary review requires a different approved provider after a completed primary review. Model agreement never replaces evidence.</p>
<form method="POST" action="{{ route('admin.research.review',$research) }}">@csrf<input type="hidden" name="request_token" value="{{ $token }}"><label class="form-label" for="review-provider">Provider</label><select class="form-select mb-2" id="review-provider" name="provider_id" required><option value="">Select a verified provider</option>@foreach($providers as $provider)<option value="{{ $provider->id }}">{{ $provider->display_name }} · {{ $provider->model_identifier }}</option>@endforeach</select><label for="review-role" class="form-label">Review role</label><select id="review-role" class="form-select mb-2" name="role"><option value="primary">Primary</option><option value="secondary">Secondary independent provider</option></select><label class="form-check admin-check"><input class="form-check-input" type="checkbox" name="confirm" value="yes" required><span>I authorize sending the bounded evidence to this provider; charges may apply</span></label><button class="btn btn-outline-dark" @disabled($providers->isEmpty())>Request Advisory Review</button></form>
@can('create',\App\Models\Article::class)
<h2 class="h5 mt-4">Evidence-grounded unpublished draft</h2>
@if ($research->report_json['planned_for'] ?? null)<p>Planned draft date <time datetime="{{ $research->report_json['planned_for'] }}">{{ $research->report_json['planned_for'] }}</time>.</p>@endif<p>Only ready research can enter the existing AI generation flow. Results require a separate Save Unpublished Draft action. No publication occurs here.</p><form method="POST" action="{{ route('admin.research.draft',$research) }}">@csrf<input type="hidden" name="request_token" value="{{ $token }}"><label for="draft-provider" class="form-label">Provider</label><select id="draft-provider" name="provider_id" class="form-select mb-2" required><option value="">Select a verified provider</option>@foreach($providers as $provider)<option value="{{ $provider->id }}">{{ $provider->display_name }}</option>@endforeach</select><label for="draft-category" class="form-label">Category</label><select id="draft-category" name="category_id" class="form-select mb-2" required>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->default_name }}</option>@endforeach</select><label class="form-check admin-check"><input class="form-check-input" name="confirm" type="checkbox" value="yes" required><span>I authorize an unverified AI draft using only this reviewed evidence; charges may apply</span></label><button class="btn btn-admin-red" @disabled($decision !== 'ready_for_editorial' || $providers->isEmpty() || $categories->isEmpty())>Generate Unpublished Draft</button></form>
@endcan
@endif
<h2 class="h5 mt-4">AI operation history</h2>
@include('admin.research.corrective')
@forelse($reviews as $review)
<div class="border rounded p-3 mb-2"><p>#{{ $review->id }} {{ $review->task }} · {{ $review->status }} · {{ ($review->result_json['simulated'] ?? false) ? 'SIMULATED' : 'Live status not implied' }}</p><a href="{{ route('admin.ai.runs.show',$review) }}">View operation and usage</a>@foreach($review->result_json['reviews'] ?? [] as $item)<p>Claim #{{ $item['claim_id'] }} · {{ $item['verdict'] }} · {{ $item['notes'] }}</p>@endforeach</div>
@empty
<p>No AI review or drafting operation has been requested.</p>
@endforelse
</section>
@endsection
