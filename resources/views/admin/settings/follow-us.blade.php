@extends('layouts.admin')

@section('title', 'Footer / Follow Us')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <h1 class="h4 mb-0">Footer / Follow Us</h1>
    <a href="{{ route('admin.settings.footer').'#footer-social-links' }}">Footer settings</a>
</div>
@include('admin.settings.social-links')
@endsection
