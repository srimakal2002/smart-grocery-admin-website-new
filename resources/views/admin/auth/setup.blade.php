@extends('admin.layouts.guest')

@section('title', 'Initial Super Admin Setup')

@section('content')
    <div class="card auth-card bg-white p-4 p-md-5">
        <div class="text-center mb-4">
            <span class="brand-badge mb-3">
                <i class="bi bi-shield-check"></i>
            </span>
            <h4 class="fw-bold mb-1 text-dark">First-Run Admin Setup</h4>
            <p class="text-muted small mb-0">Create the primary Super Admin account to unlock your store dashboard.</p>
        </div>

        <form method="POST" action="{{ route('admin.setup.submit') }}" novalidate>
            @csrf

            <div class="mb-3">
                <label for="name" class="form-label small fw-semibold">Full Name</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    class="form-control @error('name') is-invalid @enderror"
                    placeholder="Store Administrator"
                    required
                    autofocus
                >
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold">Admin Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    class="form-control @error('email') is-invalid @enderror"
                    placeholder="admin@freshmart.local"
                    required
                >
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="password" class="form-label small fw-semibold">Password</label>
                <div class="input-group">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Min 8 chars, mixed case & number"
                        required
                    >
                    <button
                        class="btn btn-outline-secondary bg-light text-muted"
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

            <div class="mb-4">
                <label for="password_confirmation" class="form-label small fw-semibold">Confirm Password</label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    class="form-control"
                    placeholder="Re-enter password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-emerald w-100 py-2 fw-semibold">
                <i class="bi bi-person-check me-1"></i> Create Super Admin &amp; Continue
            </button>
        </form>
    </div>
@endsection
