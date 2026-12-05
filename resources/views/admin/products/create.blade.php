@extends('admin.layouts.app')

@section('title', 'Add Product')
@section('page_title', 'Add Product')
@section('page_subtitle', 'Create a new grocery catalog item')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Add New Product</h4>
            <p class="text-muted small mb-0">Provide product pricing, stock, unit, and multiple images.</p>
        </div>
        <a href="{{ route('admin.products.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Products
        </a>
    </div>

    <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.products._form')
    </form>
@endsection
