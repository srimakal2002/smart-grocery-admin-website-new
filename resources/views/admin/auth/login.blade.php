@extends('admin.layouts.guest')

@section('title', 'Admin Login')

@section('content')
    <div class="card auth-card bg-white p-4 p-md-5">
        <div class="text-center mb-4">
            <span class="brand-badge mb-3">
                <i class="bi bi-basket2-fill"></i>
            </span>
            <h4 class="fw-bold mb-1 text-dark">Admin Console</h4>
            <p class="text-muted small mb-0">Sign in to manage FreshMart Smart Grocery</p>
        </div>

        @if (session('error'))
            <div class="alert alert-danger d-flex align-items-center gap-2 small py-2" role="alert">
                <i class="bi bi-exclamation-octagon-fill"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if (session('success'))
            <div class="alert alert-success d-flex align-items-center gap-2 small py-2" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" novalidate>
            @csrf

            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold">Admin Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="bi bi-envelope"></i>
                    </span>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="form-control border-start-0 @error('email') is-invalid @enderror"
                        placeholder="admin@freshmart.local"
                        required
                        autofocus
                        autocomplete="username"
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label small fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="bi bi-lock"></i>
                    </span>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control border-start-0 border-end-0 @error('password') is-invalid @enderror"
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                    >
                    <button
                        class="btn btn-outline-secondary border-start-0 border-light-subtle bg-light text-muted"
                        type="button"
                        data-toggle-password="password"
                        aria-label="Toggle password visibility"
                    >
                        <i class="bi bi-eye"></i>
                    </button>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label small text-muted" for="remember">
                        Keep me signed in
                    </label>
                </div>
                <span class="badge bg-success-subtle text-success border border-success-subtle">
                    <i class="bi bi-shield-lock me-1"></i>Admin Guard
                </span>
            </div>

            <button type="submit" class="btn btn-emerald w-100 py-2 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Admin Panel
            </button>
        </form>
    </div>

    <p class="text-center text-muted small mt-3 mb-0">
        Dedicated administrator portal &middot; Separate from customer accounts
    </p>
@endsection
