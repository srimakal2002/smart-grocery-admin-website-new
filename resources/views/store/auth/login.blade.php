@extends('store.layouts.app')

@section('title', 'Customer Login')

@section('content')
    <div class="row justify-content-center py-3">
        <div class="col-12 col-md-7 col-lg-5">
            <div class="card-store p-4 p-lg-5">
                <div class="text-center mb-4">
                    <span class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-2" style="width: 52px; height: 52px;">
                        <i class="bi bi-person-check fs-4"></i>
                    </span>
                    <h4 class="fw-bold mb-1">Welcome Back</h4>
                    <p class="text-muted small mb-0">Sign in to manage your grocery cart, addresses, and orders.</p>
                </div>

                <form method="POST" action="{{ route('store.login.submit') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="loginEmail" class="form-label small fw-semibold">Email Address</label>
                        <input
                            type="email"
                            id="loginEmail"
                            name="email"
                            value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror"
                            placeholder="you@example.com"
                            required
                            autofocus
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="loginPassword" class="form-label small fw-semibold">Password</label>
                        <input
                            type="password"
                            id="loginPassword"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Enter your password"
                            required
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="rememberMe" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                            <label class="form-check-label small text-muted" for="rememberMe">Remember me</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-emerald w-100 fw-semibold py-2 mb-3">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
                    </button>

                    <div class="text-center small text-muted">
                        New to {{ $siteSettings['site_name'] ?? 'FreshMart' }}?
                        <a href="{{ route('store.register') }}" class="text-success fw-semibold text-decoration-none">Create an account</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
