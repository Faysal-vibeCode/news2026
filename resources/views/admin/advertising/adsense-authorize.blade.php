@extends('layouts.admin')
@section('title', 'Authorize AdSense reporting')
@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">Authorize AdSense reporting</h1>
    @env(['local', 'testing'])
        <p>Use a simulated read-only grant to select a fixture account.</p>
        <a class="btn btn-admin-red" href="{{ $authorizationUrl }}" rel="noreferrer">Continue with fixture</a>
    @else
        <p>Continue to select the Google account for read-only AdSense reporting.</p>
        <a class="btn btn-admin-red" href="{{ $authorizationUrl }}" rel="noreferrer">Continue to Google</a>
    @endenv
    <a class="btn btn-outline-dark" href="{{ route('admin.ads.reporting.index') }}">Back to reporting</a>
</section>
@endsection
