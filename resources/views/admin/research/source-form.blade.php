@extends('layouts.admin')
@section('title', 'Source Approval')
@section('content')
@include('admin.research.nav')
<section class="admin-card p-3 p-lg-4"><h1 class="h4">{{ $source->exists ? 'Edit Source Approval' : 'Add Source' }}</h1>
<p>Approve public RSS 2.0 or Atom only after reviewing publisher identity, ownership, terms and retrieval permission. HTTPS, exact-host links, robots restrictions and response limits are enforced. Changing a feed URL requires a new source.</p>
<form method="POST" action="{{ $source->exists ? route('admin.research.sources.update',$source) : route('admin.research.sources.store') }}" data-single-submit>
@csrf
@if($source->exists)
@method('PUT')
<input type="hidden" name="version" value="{{ old('version',$source->lock_version) }}">
@endif
<x-cms.field name="name" label="Publisher name" :value="$source->name" max="120" :required="true" />
<x-cms.field name="feed_url" label="Approved feed URL (HTTPS)" :value="$source->feed_url" max="1000" :required="true" />
<label for="source-type" class="form-label">Source type</label><select id="source-type" name="source_type" class="form-select mb-3">@foreach(['primary','official','secondary'] as $type)<option value="{{ $type }}" @selected(old('source_type',$source->source_type) === $type)>{{ ucfirst($type) }}</option>@endforeach</select>
<x-cms.field name="ownership_group" label="Common owner / origin group" :value="$source->ownership_group" max="120" :required="true" />
<x-cms.field name="rights_notes" label="Permission, terms and identity review notes" :value="$source->rights_notes" max="2000" :required="true" />
<fieldset class="border rounded p-3 mb-3"><legend class="float-none w-auto fs-6 px-2">Transparent source assessment</legend><p>No score or reliability guarantee. Record actual evidence and limitations for every criterion before activation.</p>@foreach(\App\Services\Research\SourceCredibility::FIELDS as $key=>$label)<x-cms.field :name="'credibility_'.$key" :label="$label" :value="$source->credibility_json['criteria'][$key] ?? ''" max="1000" />@endforeach<label class="form-check admin-check"><input class="form-check-input" type="checkbox" name="credibility_confirm" value="yes" required><span>I reviewed these criteria and their limitations; this does not verify each news claim</span></label></fieldset>
<input type="hidden" name="is_active" value="0"><label class="form-check admin-check"><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked(old('is_active',$source->is_active))><span>Enable approved public retrieval for this source</span></label>
<label class="form-check admin-check"><input class="form-check-input" name="confirm" type="checkbox" value="yes" required><span>I reviewed permission, publisher identity and ownership; this does not verify every news claim</span></label>
<button class="btn btn-admin-red" type="submit">Save Source Approval</button></form></section>
@endsection
