@extends('layouts.admin')

@section('title', 'Help')
@section('workspaceTitle', 'Help')

@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">Help</h1>
    <dl class="mb-0">
        @can('articles.manage')
        <dt>Write a news post</dt><dd><a href="{{ route('admin.news-editor.create') }}">Open AI &amp; News Room</a> to write and save an unpublished draft.</dd>
        @endcan
        @can('ai.manage')
        <dt>Prepare upcoming posts</dt><dd><a href="{{ route('admin.research.index') }}">Open Research Room</a> to gather evidence.@can('viewAny', \App\Models\Article::class) <a href="{{ route('admin.research.schedule') }}">Review upcoming publication times</a>.@endcan</dd>
        @endcan
        @can('settings.manage')
        <dt>Manage the news site</dt><dd><a href="{{ route('admin.settings.homepage') }}">Homepage</a> · <a href="{{ route('admin.settings.navigation') }}">Navigation</a> · <a href="{{ route('admin.settings.search-defaults') }}">Default SEO and redirects</a></dd>
        @endcan
        @can('ads.manage')
        <dt>Manage advertising</dt><dd><a href="{{ route('admin.ads.index') }}">Advertising</a></dd>
        @endcan
        <dt>Secure your account</dt><dd><a href="{{ route('admin.password.edit') }}">Change your password</a> under User &amp; Access.</dd>
    </dl>
</section>
@endsection
