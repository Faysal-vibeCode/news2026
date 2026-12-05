@extends('layouts.admin')
@section('title','AI Operation — '.config('app.name'))
@section('content')
@include('admin.ai.nav')
<section class="admin-card admin-ai-detail p-3 p-lg-4"><h1 class="h4">AI Operation #{{ $run->id }}</h1><dl><dt>Provider</dt><dd>{{ $run->provider->display_name }}</dd><dt>Requested model</dt><dd>{{ $run->task === 'models' ? 'Not applicable (model discovery)' : ($run->request_payload['requested_model'] ?? 'Not recorded') }}</dd><dt>Provider-reported model</dt><dd>{{ $run->model_identifier ?: 'Not reported' }}</dd><dt>Task / status</dt><dd>{{ $run->task }} · {{ $run->status }}</dd><dt>Started / finished (UTC)</dt><dd>{{ $run->started_at?->format('Y-m-d H:i:s') ?? 'Not started' }} / {{ $run->finished_at?->format('Y-m-d H:i:s') ?? 'Not finished' }}</dd><dt>Prompt version</dt><dd>{{ $run->prompt_version }}</dd></dl>
@if($run->error_category)<p role="alert">{{ $run->error_category }}. {{ $run->error_message_redacted }}</p>@endif
@if($run->result_json)
<p class="fw-semibold">{{ ($run->result_json['simulated'] ?? false) ? 'ISOLATED TEST RESULT — NOT LIVE' : 'Provider response; editorial verification still required' }}</p>
@if($run->task === 'draft')
<h2 class="h5">{{ ($run->result_json['result_status'] ?? '') === 'insufficient_evidence' ? 'Insufficient evidence' : 'Unverified draft for review' }}</h2>
<h3 class="h5 mt-3">{{ $run->result_json['headline'] }}</h3><p>{{ $run->result_json['summary'] }}</p><div class="admin-ai-copy">{{ $run->result_json['article_body'] }}</div>
<h3 class="h6 mt-4">Claims and supplied references</h3><ul>@forelse($run->result_json['claims'] as $claim)<li>{{ $claim['claim'] }} <small>({{ implode(', ',$claim['source_references']) }})</small></li>@empty<li>No evidence-backed draft claims returned.</li>@endforelse</ul>
<h3 class="h6">Unresolved claims</h3><ul>@forelse($run->result_json['unresolved_claims'] as $claim)<li>{{ $claim }}</li>@empty<li>None reported by the model. Independent review is still required.</li>@endforelse</ul>
<h3 class="h6">Editorial notes</h3><ul>@foreach($run->result_json['editorial_notes'] as $note)<li>{{ $note }}</li>@endforeach</ul>
<details class="mb-3"><summary>Supplied sources — unverified</summary>@foreach($run->request_payload['sources'] ?? [] as $source)<p><strong>{{ $source['reference'] }} · {{ $source['publisher_name'] }}</strong><br><a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">{{ $source['url'] }}</a></p><blockquote class="admin-ai-copy">{{ $source['evidence_excerpt'] }}</blockquote>@endforeach</details>
<dl><dt>Suggested meta title</dt><dd>{{ $run->result_json['meta_title'] ?: 'Not supplied' }}</dd><dt>Suggested meta description</dt><dd>{{ $run->result_json['meta_description'] ?: 'Not supplied' }}</dd></dl>
@elseif(in_array($run->task,['research_primary','research_secondary'],true))
<h2 class="h5">Advisory research review</h2><p>Model opinions are unverified analysis. They do not establish factual accuracy.</p>
@foreach($run->result_json['reviews'] ?? [] as $item)<p>Claim #{{ $item['claim_id'] }} · {{ $item['verdict'] }} · {{ $item['notes'] }}</p>@endforeach
<a href="{{ route('admin.research.show',$run->research_request_id) }}">Return to research evidence</a>
@elseif($run->task === 'research_extract')
<h2 class="h5">Unverified extracted claim suggestions</h2><p>These suggestions create no human finding. Inspect and corroborate evidence before recording a claim assessment.</p>@foreach($run->result_json['claims'] as $claim)<article class="border p-3 mb-2"><p>{{ $claim['claim_text'] }}</p><blockquote>{{ $claim['quote'] }}</blockquote><p>Evidence #{{ $claim['evidence_id'] }}</p></article>@endforeach<a href="{{ route('admin.research.show',$run->research_request_id) }}">Assess suggestions against original research</a>
@elseif($run->task === 'article_check')
<h2 class="h5">Advisory exact revision fact review</h2><p>No automatic factual approval. Revision #{{ $run->article_revision_id }}.</p>@foreach($run->result_json['reviews'] as $item)<p>{{ $item['claim_key'] }} · {{ $item['verdict'] }} · {{ $item['notes'] }}</p>@endforeach<a href="{{ route('admin.articles.validation',$run->article_id) }}">Human claim-level assessment</a>
@elseif($run->task === 'models')<h2 class="h5">Returned model identifiers</h2><ul>@foreach($run->result_json['models'] as $model)<li>{{ $model }}</li>@endforeach</ul><p class="small">Availability listing does not verify text, structured-output or image capabilities.</p>
@elseif ($run->task === 'image')
<h2 class="h5">Private illustration</h2><a href="{{ route('admin.media.edit', $run->result_json['media_id']) }}">Open illustration in Media Library</a>
@elseif (isset($run->result_json['proposal']))
<h2 class="h5">Editorial proposal</h2><dl>@foreach ($run->result_json['proposal'] as $field => $value)<dt>{{ str_replace('_', ' ', ucfirst($field)) }}</dt><dd class="text-break">{{ $value }}</dd>@endforeach</dl>
@else<p>The selected model returned the required minimal JSON response. No news was generated.</p>
@endif
@endif
<h2 class="h5">Provider-reported usage</h2>
@if($run->usage_json)@include('admin.ai.usage',['usage'=>$run->usage_json])@else<p>Not reported. No token count or billing amount is inferred.</p>@endif
<p class="small">Daily reservation: {{ $run->reserved_tokens }} estimated token units. This is an application reservation, not confirmed billing. Failed or cancelled attempts retain their reservation. No automatic retry or fallback is sent; after an uncertain timeout, check the provider before explicitly starting a new request.</p>
@if($run->article_id)<a class="btn btn-outline-dark" href="{{ route('admin.articles.edit',$run->article_id) }}">Edit Saved Draft</a>
@elseif($run->task === 'draft' && $run->status === 'completed' && ($run->result_json['result_status'] ?? '') === 'draft')@can('articles.manage')<form method="POST" action="{{ route('admin.ai.runs.draft',$run) }}" data-single-submit>@csrf<label class="form-check admin-check"><input class="form-check-input" name="confirm" type="checkbox" value="yes" required><span>Save as an unverified unpublished draft for editorial review</span></label><button class="btn btn-admin-red" type="submit">Save Unpublished Draft</button></form>@endcan
@endif
@if($run->status === 'queued')<form class="mt-3" method="POST" action="{{ route('admin.ai.runs.cancel',$run) }}" data-single-submit>@csrf<label class="form-check admin-check"><input class="form-check-input" name="confirm" type="checkbox" value="yes" required><span>Cancel this pending operation</span></label><button class="btn btn-outline-dark" type="submit">Cancel Pending Operation</button></form>@endif
<a class="btn btn-outline-dark mt-3" href="{{ route('admin.ai.runs.show',$run) }}">Refresh Status</a></section>
@endsection
