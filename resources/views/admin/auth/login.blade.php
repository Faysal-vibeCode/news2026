@extends('layouts.admin-auth')

@section('title', 'Admin Sign In — ' . config('app.name', 'News Web Application'))

@section('content')
<div class="admin-card p-4">
    <h1 class="h4 fw-bold mb-1">Administrative Sign In</h1>
    <p class="small text-secondary mb-4">Authorized personnel only.</p>

    @if (session('status'))
    <div class="alert alert-light border border-dark small mb-3" role="status">
        {{ session('status') }}
    </div>
    @endif

    @if ($errors->any())
    <div id="sign-in-errors" class="alert alert-danger border-danger small mb-3" role="alert" tabindex="-1" data-form-errors>
        {{ $errors->first() }}
    </div>
    @endif

    <form method="POST" action="{{ route('admin.login.store') }}" novalidate data-single-submit>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label fw-semibold">Email Address</label>
            <input
                id="email"
                name="email"
                type="email"
                class="form-control @error('email') is-invalid @enderror"
                value="{{ old('email', $prefilledEmail ?? '') }}"
                required
                autocomplete="username"
                @error('email') aria-invalid="true" aria-describedby="sign-in-errors" @enderror>
        </div>

        <div class="mb-4">
            <label for="password" class="form-label fw-semibold">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                class="form-control @error('password') is-invalid @enderror"
                required
                autocomplete="current-password"
                @error('password') aria-invalid="true" aria-describedby="sign-in-errors" @enderror>
        </div>

        <button type="submit" class="btn btn-admin-red w-100 py-2" data-loading-text="Signing in...">
            Sign In
        </button>
    </form>

    @if (! empty($recoveryOperational))
    <div class="mt-3 text-center">
        <a href="{{ route('admin.password.request') }}" class="small text-dark fw-semibold">
            Reset Password
        </a>
    </div>
    @endif
</div>
@endsection
