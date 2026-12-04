@extends('layouts.admin')
@section('title', 'Authorize AdSense reporting')
@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">Authorize AdSense reporting</h1>
    <p>Continue to select the Google account for read-only AdSense reporting.</p>
    <a class="btn btn-admin-red" href="{{ $authorizationUrl }}" rel="noreferrer">Continue to Google</a>
    <a class="btn btn-outline-dark" href="{{ route('admin.ads.reporting.index') }}">Back to reporting</a>
</section>
@endsection
