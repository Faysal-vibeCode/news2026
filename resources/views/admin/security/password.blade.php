@extends('layouts.admin')

@section('title', 'Password Security — ' . config('app.name', 'News Web Application'))

@section('content')
<div class="admin-card p-4">
    <h1 class="h4 fw-bold mb-2">Update Password</h1>
    <p class="small text-secondary mb-4">
        Minimum 12 characters with mixed-case letters and digits (maximum 72 UTF-8 bytes for Bcrypt). Other active sessions are invalidated on change.
    </p>

    @if ($errors->any())
        <div class="alert alert-danger small mb-3" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.password.update') }}" novalidate data-single-submit>
        @csrf
        @method('PUT')
        <input type="text" name="username" value="{{ auth()->user()?->email }}" autocomplete="username" class="visually-hidden" tabindex="-1" aria-hidden="true" readonly>

        <div class="mb-3">
            <label for="current_password" class="form-label fw-semibold">Current Password</label>
            <input
                id="current_password"
                name="current_password"
                type="password"
                class="form-control @error('current_password') is-invalid @enderror"
                required
                autocomplete="current-password"
            >
        </div>

        <div class="mb-3">
            <label for="password" class="form-label fw-semibold">New Password</label>
            <input
                id="password"
                name="password"
                type="password"
                class="form-control @error('password') is-invalid @enderror"
                required
                autocomplete="new-password"
            >
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label fw-semibold">Confirm New Password</label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                class="form-control"
                required
                autocomplete="new-password"
            >
        </div>

        <button type="submit" class="btn btn-admin-red px-4 py-2" data-loading-text="Updating...">
            Save New Password
        </button>
    </form>
</div>
@endsection
