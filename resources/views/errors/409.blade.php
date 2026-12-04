@extends('layouts.admin')
@section('title', 'Update Conflict')
@section('content')
<section class="admin-card p-3 p-lg-4"><h1 class="h4">Update Conflict</h1><p>{{ $message }}</p><p>Reload the original form and review the current record before submitting again.</p><a class="btn btn-outline-dark" href="{{ route('admin.dashboard') }}">Return to Dashboard</a></section>
@endsection
