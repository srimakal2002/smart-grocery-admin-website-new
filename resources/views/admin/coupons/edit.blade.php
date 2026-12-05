@extends('admin.layouts.app')

@section('title', 'Edit Coupon')
@section('page_title', 'Edit Coupon')
@section('page_subtitle', 'Update discount rules, limits, and active status')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Edit Coupon: {{ $coupon->code }}</h4>
            <p class="text-muted small mb-0">Modify coupon value, thresholds, usage caps, or expiration schedule.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.coupons.show', $coupon) }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-eye me-1"></i> View Details
            </a>
            <a href="{{ route('admin.coupons.index') }}" class="btn btn-light border btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Coupons
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.coupons.update', $coupon) }}" novalidate>
        @csrf
        @method('PUT')
        @include('admin.coupons._form', ['coupon' => $coupon])
    </form>
@endsection
