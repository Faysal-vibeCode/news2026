@extends('layouts.admin')

@section('title', 'Search')
@section('workspaceTitle', 'Search')

@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">Search results</h1>
    <ul class="list-unstyled">
        @forelse ($results as $route => $label)
        <li class="admin-list-row"><a href="{{ route($route) }}">{{ $label }}</a></li>
        @empty
        <li>No matching dashboard sections.</li>
        @endforelse
    </ul>
    @can('viewAny', \App\Models\Article::class)
    <a class="btn btn-outline-dark" href="{{ route('admin.articles.index', ['q' => $query]) }}">Search post headlines</a>
    @endcan
</section>
@endsection
