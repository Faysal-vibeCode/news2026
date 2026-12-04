@extends('layouts.admin-auth')

@section('title', 'Password Recovery — ' . config('app.name', 'News Web Application'))

@section('content')
<div class="admin-card p-4 shadow-sm">
    <h1 class="h4 fw-bold mb-1">Password Recovery</h1>
    <p class="small text-secondary mb-4">Enter your administrative email address to request a reset link.</p>

    @if (session('status'))
        <div class="alert alert-light border border-dark small mb-3" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger small mb-3" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.password.email') }}" novalidate data-single-submit>
        @csrf

        <div class="mb-4">
            <label for="email" class="form-label fw-semibold">Email Address</label>
            <input
                id="email"
                name="email"
                type="email"
                class="form-control"
                value="{{ old('email') }}"
                required
                autocomplete="email"
            >
        </div>

        <button type="submit" class="btn btn-admin-red w-100 py-2" data-loading-text="Requesting...">
            Request Password Reset
        </button>
    </form>

    <div class="mt-3 text-center">
        <a href="{{ route('admin.login') }}" class="small text-dark fw-semibold">Back to Sign In</a>
    </div>
</div>
@endsection
