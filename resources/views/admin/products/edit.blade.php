@extends('admin.layouts.app')

@section('title', 'Edit Product')
@section('page_title', 'Edit Product')
@section('page_subtitle', 'Modify product details, pricing, stock, and gallery images')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Edit Product: {{ $product->name }}</h4>
            <p class="text-muted small mb-0">SKU: <code>{{ $product->sku }}</code></p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.products.show', $product) }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-eye me-1"></i> View Details
            </a>
            <a href="{{ route('admin.products.index') }}" class="btn btn-light border btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Products
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('admin.products._form', ['product' => $product])
    </form>

    {{-- External forms for individual gallery image actions (prevents nested HTML forms) --}}
    @foreach ($product->images as $img)
        <form id="set-primary-image-{{ $img->id }}"
              method="POST"
              action="{{ route('admin.products.images.primary', [$product, $img]) }}"
              class="d-none">
            @csrf
            @method('PATCH')
        </form>

        <form id="delete-product-image-{{ $img->id }}"
              method="POST"
              action="{{ route('admin.products.images.destroy', [$product, $img]) }}"
              class="d-none">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
@endsection
