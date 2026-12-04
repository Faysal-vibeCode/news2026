@extends('layouts.admin-auth')

@section('title', 'Complete Password Reset — ' . config('app.name', 'News Web Application'))

@section('content')
<div class="admin-card p-4 shadow-sm">
    <h1 class="h4 fw-bold mb-1">Set New Password</h1>
    <p class="small text-secondary mb-4">Minimum 12 characters with mixed case and digits (max 72 bytes).</p>

    @if ($errors->any())
        <div class="alert alert-danger small mb-3" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.password.store') }}" novalidate data-single-submit>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="mb-3">
            <label for="email" class="form-label fw-semibold">Email Address</label>
            <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $email) }}" autocomplete="username" required>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label fw-semibold">New Password</label>
            <input id="password" name="password" type="password" class="form-control" required autocomplete="new-password">
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label fw-semibold">Confirm New Password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password">
        </div>

        <button type="submit" class="btn btn-admin-red w-100 py-2" data-loading-text="Updating...">
            Update Password
        </button>
    </form>
</div>
@endsection
