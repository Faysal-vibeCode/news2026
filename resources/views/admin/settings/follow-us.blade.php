@extends('layouts.admin')

@php($social = request()->routeIs('admin.social.urls*'))
@section('title', $social ? 'Page URLs' : 'Footer / Follow Us')
@section('workspaceTitle', $social ? 'Social Share Config' : 'Settings')

@section('content')
@if ($social)@include('admin.social.nav')@endif
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <h1 class="h4 mb-0">{{ $social ? 'Page URLs' : 'Footer / Follow Us' }}</h1>
    <a href="{{ route('admin.settings.footer').'#footer-social-links' }}">Footer settings</a>
</div>
@include('admin.settings.social-links')
@endsection
