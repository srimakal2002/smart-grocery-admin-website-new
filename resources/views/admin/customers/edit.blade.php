@extends('admin.layouts.app')

@section('title', 'Edit Customer - '.$customer->name)
@section('page_title', 'Edit Customer')
@section('page_subtitle', 'Update customer profile information and account status')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Edit Customer #{{ $customer->id }}</h4>
            <p class="text-muted small mb-0">Modify contact details or enable/disable storefront access.</p>
        </div>
        <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Customer
        </a>
    </div>

    <div class="row">
        <div class="col-12 col-lg-7">
            <form method="POST" action="{{ route('admin.customers.update', $customer) }}" class="card card-clean p-4" novalidate>
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="name" class="form-label small fw-semibold">
                        Full Name <span class="text-danger">*</span>
                    </label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $customer->name) }}"
                        class="form-control @error('name') is-invalid @enderror"
                        required
                        maxlength="150"
                    >
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold">
                        Email Address <span class="text-danger">*</span>
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email', $customer->email) }}"
                        class="form-control @error('email') is-invalid @enderror"
                        required
                        maxlength="255"
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label small fw-semibold">Phone Number</label>
                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        value="{{ old('phone', $customer->phone) }}"
                        class="form-control @error('phone') is-invalid @enderror"
                        placeholder="+1 555-010-9988"
                        maxlength="25"
                    >
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="is_active" class="form-label small fw-semibold">
                        Account Status <span class="text-danger">*</span>
                    </label>
                    @php
                        $currentActive = (string) old('is_active', $customer->is_active ? '1' : '0');
                    @endphp
                    <select id="is_active" name="is_active" class="form-select @error('is_active') is-invalid @enderror" required>
                        <option value="1" {{ $currentActive === '1' ? 'selected' : '' }}>Active (Allowed to sign in and place orders)</option>
                        <option value="0" {{ $currentActive === '0' ? 'selected' : '' }}>Inactive (Deactivated)</option>
                    </select>
                    @error('is_active')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-emerald px-4 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Save Changes
                    </button>
                    <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-light border px-4">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
