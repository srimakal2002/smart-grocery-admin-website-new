@extends('store.layouts.app')

@section('title', 'Create Account')

@section('content')
    <div class="row justify-content-center py-3">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card-store p-4 p-lg-5">
                <div class="text-center mb-4">
                    <span class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-2" style="width: 52px; height: 52px;">
                        <i class="bi bi-person-plus fs-4"></i>
                    </span>
                    <h4 class="fw-bold mb-1">Create Customer Account</h4>
                    <p class="text-muted small mb-0">Order fresh organic groceries with fast doorstep delivery.</p>
                </div>

                <form method="POST" action="{{ route('store.register.submit') }}" novalidate>
                    @csrf

                    <div class="row g-3">
                        <div class="col-12">
                            <label for="regName" class="form-label small fw-semibold">Full Name</label>
                            <input
                                type="text"
                                id="regName"
                                name="name"
                                value="{{ old('name') }}"
                                class="form-control @error('name') is-invalid @enderror"
                                placeholder="e.g., Priya Nair"
                                required
                                autofocus
                            >
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="regEmail" class="form-label small fw-semibold">Email Address</label>
                            <input
                                type="email"
                                id="regEmail"
                                name="email"
                                value="{{ old('email') }}"
                                class="form-control @error('email') is-invalid @enderror"
                                placeholder="you@example.com"
                                required
                            >
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="regPhone" class="form-label small fw-semibold">Phone Number</label>
                            <input
                                type="text"
                                id="regPhone"
                                name="phone"
                                value="{{ old('phone') }}"
                                class="form-control @error('phone') is-invalid @enderror"
                                placeholder="+91 98765 43210"
                                required
                            >
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="regPassword" class="form-label small fw-semibold">Password</label>
                            <input
                                type="password"
                                id="regPassword"
                                name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="Minimum 8 characters"
                                required
                            >
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="regPasswordConfirm" class="form-label small fw-semibold">Confirm Password</label>
                            <input
                                type="password"
                                id="regPasswordConfirm"
                                name="password_confirmation"
                                class="form-control"
                                placeholder="Re-enter password"
                                required
                            >
                        </div>
                    </div>

                    <button type="submit" class="btn btn-emerald w-100 fw-semibold py-2 mt-4 mb-3">
                        <i class="bi bi-check2-circle me-1"></i> Register Account
                    </button>

                    <div class="text-center small text-muted">
                        Already have an account?
                        <a href="{{ route('store.login') }}" class="text-success fw-semibold text-decoration-none">Sign in</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
