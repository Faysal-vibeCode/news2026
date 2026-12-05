@extends('layouts.admin')
@section('title', 'Exact Revision Validation')
@section('content')
<section class="admin-card p-3 p-lg-4 admin-ai-detail">
<h1 class="h4">Exact Revision Validation</h1>
<p>Article #{{ $article->id }} · revision #{{ $article->current_revision_id }}. Literal checks and AI opinions are advisory. Inspect original evidence for every material segment, including names, locations, attribution, metadata and translations.</p>
@if ($qualityWarnings !== [])
<p class="mb-1"><strong>Editorial quality warnings</strong> · Review these alongside the exact-revision evidence.</p>
<ul>
    @foreach ($qualityWarnings as $locale => $warnings)
        @foreach ($warnings as $warning)
        <li>{{ $locale }} · {{ $warning }}</li>
        @endforeach
    @endforeach
</ul>
@endif
<a class="btn btn-outline-dark mb-3" href="{{ route('admin.articles.edit',$article) }}">Return to Article</a>
<form method="POST" action="{{ route('admin.articles.validation.action',[$article,'analyze']) }}">@csrf<input type="hidden" name="revision_id" value="{{ $article->current_revision_id }}"><label class="form-check admin-check"><input type="checkbox" name="confirm" value="yes" required><span>Analyze this exact revision and current duplicate candidates</span></label><button class="btn btn-outline-dark">Analyze Current Revision</button></form>
@if($check)
<p class="mt-3"><strong>Status:</strong> {{ $check->status }} · Assessment version {{ $check->lock_version }}</p>
<p>Risk: {{ implode(', ',$check->report_json['risk_tags']) ?: 'None detected by bounded screening; human assessment still applies' }}</p>
<p>{{ $check->report_json['limitations'] }}</p>
@foreach($copy['sources'] ?? [] as $index => $source)<details class="border rounded p-3 mb-2"><summary>S{{ $index+1 }} · {{ $source['publisher_name'] }}</summary><p>{{ $source['evidence_excerpt'] }}</p><a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">Original source</a></details>@endforeach
<form method="POST" action="{{ route('admin.articles.validation.action',[$article,'assess']) }}" data-single-submit>@csrf
<input type="hidden" name="revision_id" value="{{ $article->current_revision_id }}"><input type="hidden" name="version" value="{{ $check->lock_version }}">
@foreach($check->report_json['claims'] as $claim)
@php($saved = $check->assessments_json['claims'][$claim['key']] ?? [])
<fieldset class="border rounded p-3 my-3"><legend class="h6">{{ $claim['locale'] }} · {{ $claim['field'] }} · Segment {{ $loop->iteration }}</legend><p>{{ $claim['text'] }}</p><p class="small">Literal finding: {{ $claim['decision'] }} {{ implode(', ',$claim['issues']) }}</p>
@foreach($check->advisory_json['reviews'] ?? [] as $opinion)@if($opinion['claim_key'] === $claim['key'])<p class="small">AI advisory: {{ $opinion['verdict'] }} · {{ $opinion['notes'] }}</p>@endif
@endforeach
<label class="form-label" for="decision-{{ $claim['key'] }}">Human decision</label><select class="form-select mb-2" id="decision-{{ $claim['key'] }}" name="claims[{{ $claim['key'] }}][decision]">@foreach(['unresolved','supported','contradicted'] as $option)<option @selected(($saved['decision'] ?? 'unresolved') === $option)>{{ $option }}</option>@endforeach</select>
<label class="form-label" for="source-{{ $claim['key'] }}">Supporting source reference</label><select class="form-select mb-2" id="source-{{ $claim['key'] }}" name="claims[{{ $claim['key'] }}][source_reference]"><option value="">Unresolved</option>@foreach($copy['sources'] ?? [] as $index => $source)<option value="S{{ $index+1 }}" @selected(($saved['source_reference'] ?? '') === 'S'.($index+1))>S{{ $index+1 }} · {{ $source['publisher_name'] }}</option>@endforeach</select>
<label class="form-label" for="quote-{{ $claim['key'] }}">Verbatim supporting evidence</label><textarea class="form-control mb-2" id="quote-{{ $claim['key'] }}" name="claims[{{ $claim['key'] }}][quote]" maxlength="1500">{{ $saved['quote'] ?? '' }}</textarea>
<label class="form-label" for="notes-{{ $claim['key'] }}">Findings: names, dates, numbers, places, quotations, attribution and uncertainty</label><textarea class="form-control mb-2" id="notes-{{ $claim['key'] }}" name="claims[{{ $claim['key'] }}][notes]" maxlength="1000" required>{{ $saved['notes'] ?? '' }}</textarea>
<label class="form-check admin-check"><input type="checkbox" name="claims[{{ $claim['key'] }}][advisory_disagreement_resolved]" value="yes"><span>I resolved any contrary AI opinion against the original evidence in these findings</span></label></fieldset>
@endforeach
@foreach($check->report_json['duplicates'] as $candidate)<fieldset class="border rounded p-3 mb-3"><legend class="h6">Duplicate candidate #{{ $candidate['article_id'] }} · {{ $candidate['classification'] }}</legend><p>{{ $candidate['headline'] }} · Title similarity {{ $candidate['headline_similarity'] }} · {{ implode(', ',$candidate['reasons']) }}</p><label class="form-label" for="dup-{{ $loop->index }}">Editorial event comparison</label><select id="dup-{{ $loop->index }}" class="form-select" name="duplicates[{{ $candidate['article_id'] }}][decision]"><option value="unresolved">Unresolved</option><option value="distinct_or_follow_up">Distinct event, translation or genuine follow-up supported by evidence</option></select><label class="form-label" for="dup-notes-{{ $loop->index }}">Evidence and event/date findings (exact duplicates cannot be approved)</label><textarea id="dup-notes-{{ $loop->index }}" class="form-control" name="duplicates[{{ $candidate['article_id'] }}][notes]" maxlength="1000" required></textarea></fieldset>@endforeach
<x-cms.field name="notes" label="Overall human assessment and remaining uncertainty" max="2000" :required="true" />
<label class="form-check admin-check"><input type="checkbox" name="confirm" value="yes" required><span>I inspected the evidence; model agreement is not proof</span></label><button class="btn btn-admin-red" @disabled(empty($check->report_json['claims']))>Record Claim-Level Assessment</button></form>
@if($check->report_json['risk_tags'])<h2 class="h5 mt-4">Developing and high-impact news</h2><p>A different authorized human must endorse the exact reviewed revision. Preserve preliminary findings, dates, contradictions and corrections.</p><form method="POST" action="{{ route('admin.articles.validation.action',[$article,'risk']) }}">@csrf<input type="hidden" name="revision_id" value="{{ $article->current_revision_id }}"><input type="hidden" name="version" value="{{ $check->lock_version }}"><x-cms.field name="notes" label="Independent risk review findings" max="2000" :required="true" /><label class="form-check admin-check"><input type="checkbox" name="confirm" value="yes" required><span>I independently checked the high-risk claims and uncertainty</span></label><button class="btn btn-outline-dark" @disabled($check->status !== 'reviewed' || $check->reviewer_id === auth()->id())>Endorse High-Risk Revision</button></form>@endif
@can('ai.manage')<h2 class="h5 mt-4">Semantic AI advisory</h2><p>Uses the existing gated provider engine and budgets. An opinion cannot approve publication.</p><form method="POST" action="{{ route('admin.articles.validation.action',[$article,'advisory']) }}">@csrf<input type="hidden" name="revision_id" value="{{ $article->current_revision_id }}"><input type="hidden" name="version" value="{{ $check->lock_version }}"><input type="hidden" name="request_token" value="{{ $token }}"><label for="advisory-provider" class="form-label">Verified provider</label><select id="advisory-provider" name="provider_id" class="form-select" required>@foreach($providers as $provider)<option value="{{ $provider->id }}" @selected(($factDefault['id'] ?? null) === $provider->id && ($factDefault['model'] ?? null) === $provider->model_identifier)>{{ $provider->display_name }}</option>@endforeach</select><label class="form-check admin-check"><input type="checkbox" name="confirm" value="yes" required><span>Authorize this bounded evidence transfer under the existing live gates; charges may apply</span></label><button class="btn btn-outline-dark" @disabled($providers->isEmpty())>Request Semantic Advisory</button></form>@endcan
@endif
</section>
@endsection
