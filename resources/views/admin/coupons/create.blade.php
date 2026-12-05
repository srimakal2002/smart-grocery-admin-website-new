@extends('admin.layouts.app')

@section('title', 'Create Coupon')
@section('page_title', 'Create Coupon')
@section('page_subtitle', 'Configure a new promotional discount code for customers')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Create New Coupon</h4>
            <p class="text-muted small mb-0">Set discount rules, minimum order subtotal, usage caps, and validity dates.</p>
        </div>
        <a href="{{ route('admin.coupons.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Coupons
        </a>
    </div>

    <form method="POST" action="{{ route('admin.coupons.store') }}" novalidate>
        @csrf
        @include('admin.coupons._form')
    </form>
@endsection
