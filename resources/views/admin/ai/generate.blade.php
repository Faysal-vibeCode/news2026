@extends('layouts.admin')
@section('title','Generate AI Draft — '.config('app.name'))
@section('content')
@include('admin.ai.nav')
<section class="admin-card p-3 p-lg-4"><h1 class="h4">Generate AI Draft</h1><p class="small">Supplied evidence is sent only to the selected approved provider. No source URL is fetched here. Missing evidence produces research questions, not a publishable article. No automatic publication, fallback or image generation.</p>
<form method="POST" action="{{ route('admin.ai.generate.store') }}" data-single-submit>@csrf<input type="hidden" name="request_token" value="{{ old('request_token',$token) }}">
<label class="form-label" for="generation-provider">Provider and model</label><select id="generation-provider" name="provider_id" class="form-select mb-3"><option value="">Select a verified active provider</option>@foreach($providers as $provider)<option value="{{ $provider->id }}" @selected(old('provider_id',$defaultId) == $provider->id)>{{ $provider->display_name }} · {{ $provider->model_identifier }} · {{ app(\App\Services\Ai\ProviderConfiguration::class)->status($provider) }}</option>@endforeach</select>
<x-cms.field name="topic" label="Topic or proposed headline" max="500" :required="true" />
<label class="form-label" for="generation-category">Category</label><select class="form-select mb-3" id="generation-category" name="category_id">@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->default_name }}</option>@endforeach</select>
<label class="form-label" for="generation-language">Language</label><select class="form-select mb-3" id="generation-language" name="locale">@foreach($locales as $locale)<option value="{{ $locale->code }}" @selected(old('locale','en') === $locale->code)>{{ $locale->native_name }}</option>@endforeach</select>
<fieldset class="border rounded p-3 mb-3"><legend class="float-none w-auto px-2 fs-6">Supplied sources (up to eight)</legend><div data-repeat-list="ai-source" data-next-index="{{ count(old('sources',[])) }}">@foreach(old('sources',[]) as $index=>$source)@include('admin.ai.source',compact('index','source'))@endforeach</div><template data-repeat-template="ai-source">@include('admin.ai.source',['index'=>'__INDEX__','source'=>[]])</template><button class="btn btn-outline-dark" type="button" data-repeat-add="ai-source">Add Source</button></fieldset>
<label class="form-check admin-check"><input class="form-check-input" name="confirm" type="checkbox" value="yes" required><span>I authorize sending only this supplied material to the selected provider and understand API usage may be charged</span></label>
<button class="btn btn-admin-red" type="submit">Generate Draft</button></form></section>
@endsection
