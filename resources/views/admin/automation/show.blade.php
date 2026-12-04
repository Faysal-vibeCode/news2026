@extends('layouts.admin')
@section('title', 'Automation Run Review')
@section('content')
@include('admin.automation.nav')
<section class="admin-card p-3 p-lg-4 admin-ai-detail"><h1 class="h4">Automation Run #{{ $run->id }}</h1><p><strong>State: {{ str_replace('_',' ',$run->state) }}</strong> · Master: {{ $settings['enabled'] ? 'ON' : 'OFF' }}</p><p>Mode: {{ $run->mode }} · Language: {{ $run->locale }} · Category #{{ $run->category_id }} · Acting account #{{ $run->actor_id }}</p>
@if($run->error_category)<p class="alert alert-warning">{{ $run->error_category }}</p>@endif
<p>Human research review, exact fingerprints, manual editorial approval and existing media requirements cannot be bypassed. Uncertain provider outcomes are never automatically retried.</p>
<div class="d-flex flex-wrap gap-2 mb-3"><a class="btn btn-outline-dark" href="{{ route('admin.automation.show',$run) }}">Refresh Run Status</a>@if($run->research_request_id)<a class="btn btn-outline-dark" href="{{ route('admin.research.show',$run->research_request_id) }}">Review Research</a>@endif @if($run->ai_run_id)<a class="btn btn-outline-dark" href="{{ route('admin.ai.runs.show',$run->ai_run_id) }}">Review AI Operation</a>@endif @if($run->article_id)<a class="btn btn-outline-dark" href="{{ route('admin.articles.edit',$run->article_id) }}">Review Article</a>@endif</div>
<dl><dt>Exact research fingerprint</dt><dd>{{ $run->research_fingerprint ?? 'Not captured; review not resumed' }}</dd><dt>Approved article revision</dt><dd>{{ $run->expected_revision_id ?? 'Not applicable yet' }}</dd><dt>Publication due (UTC)</dt><dd>{{ $run->due_at?->utc()->toAtomString() ?? 'Not applicable' }}</dd></dl>
@if(! in_array($run->state,\App\Services\Automation\AutomationService::TERMINAL,true))
@foreach(['advance'=>'Process Next Safe Stage','resume'=>'Resume Reviewed Run','reconcile'=>'Reconcile Completed AI Child','cancel'=>'Cancel Run'] as $action=>$label)
@if($action === 'cancel' || $action === 'advance' && in_array($run->state,\App\Services\Automation\AutomationService::RUNNABLE,true) || $action === 'resume' && in_array($run->state,['waiting_review','waiting_adjudication','paused','blocked_dependencies','waiting_activation'],true) || $action === 'reconcile' && $run->state === 'needs_reconciliation')
<form class="border rounded p-3 mb-3" method="POST" action="{{ route('admin.automation.action',[$run,$action]) }}">@csrf<input type="hidden" name="version" value="{{ $run->lock_version }}"><label class="form-check admin-check"><input class="form-check-input" name="confirm" type="checkbox" value="yes" required><span>{{ $action === 'resume' ? 'Applicable review is complete; do not retry an uncertain paid operation' : ($action === 'cancel' ? 'Cancel unstarted stages; in-flight operations cannot be cancelled' : 'Advance only the next permitted stage using current gates') }}</span></label><button class="btn {{ $action === 'cancel' ? 'btn-outline-dark' : 'btn-admin-red' }}" @disabled($action !== 'cancel' && ! $settings['enabled'])>{{ $label }}</button></form>
@endif
@endforeach
@endif
<h2 class="h5">Operational history</h2><ol>@foreach($run->history_json as $entry)<li class="mb-2">{{ $entry['at'] }} · {{ str_replace('_',' ',$entry['state']) }}@if($entry['reason']) · {{ $entry['reason'] }}@endif</li>@endforeach</ol></section>
@endsection
