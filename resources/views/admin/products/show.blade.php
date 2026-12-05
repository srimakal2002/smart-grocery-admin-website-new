@extends('admin.layouts.app')

@section('title', $product->name)
@section('page_title', 'Product Details')
@section('page_subtitle', 'Inspect catalog specifications, stock health, and image gallery')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">{{ $product->name }}</h4>
            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                <span>SKU: <code class="text-dark">{{ $product->sku }}</code></span>
                <span>&middot;</span>
                <span>Category: <strong class="text-dark">{{ $product->category?->name ?? 'Uncategorized' }}</strong></span>
                <span>&middot;</span>
                <span>Linked Order Items: <strong class="text-dark">{{ $product->order_items_count }}</strong></span>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-emerald btn-sm">
                <i class="bi bi-pencil-square me-1"></i> Edit Product
            </a>
            <form method="POST" action="{{ route('admin.products.toggle-status', $product) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-sm {{ $product->status === 'active' ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                    {{ $product->status === 'active' ? 'Deactivate' : 'Activate' }}
                </button>
            </form>
            <button type="button"
                    class="btn btn-outline-danger btn-sm"
                    data-confirm-form="#delete-product-show"
                    data-confirm-message="Are you sure you want to delete &quot;{{ $product->name }}&quot;?">
                <i class="bi bi-trash me-1"></i> Delete
            </button>
            <a href="{{ route('admin.products.index') }}" class="btn btn-light border btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <form id="delete-product-show" method="POST" action="{{ route('admin.products.destroy', $product) }}" class="d-none">
        @csrf
        @method('DELETE')
    </form>

    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <div class="card card-clean p-4 h-100">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Product Gallery</h6>
                @if ($product->images->isNotEmpty())
                    <div class="mb-3 text-center bg-light rounded-3 p-3 border">
                        <img
                            src="{{ $product->primary_image_url }}"
                            alt="{{ $product->name }}"
                            class="img-fluid rounded"
                            style="max-height: 280px; object-fit: contain;"
                        >
                    </div>
                    <div class="row g-2">
                        @foreach ($product->images as $img)
                            <div class="col-4">
                                <div class="border rounded p-1 bg-light position-relative">
                                    <img
                                        src="{{ $img->image_url }}"
                                        alt="{{ $product->name }}"
                                        class="img-fluid rounded w-100"
                                        style="height: 70px; object-fit: cover;"
                                    >
                                    @if ($img->is_primary)
                                        <span class="badge bg-success position-absolute top-0 start-0 m-1" style="font-size: 0.65rem;">Primary</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-5 bg-light rounded-3 border text-muted">
                        <i class="bi bi-image fs-1 text-success opacity-50 d-block mb-2"></i>
                        No images uploaded for this product.
                    </div>
                @endif
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="card card-clean p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h6 class="fw-bold mb-0">Specifications &amp; Pricing</h6>
                    @if ($product->status === 'active')
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                    @else
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Inactive</span>
                    @endif
                </div>

                <dl class="row mb-0">
                    <dt class="col-sm-4 text-muted small">Slug</dt>
                    <dd class="col-sm-8"><code>{{ $product->slug }}</code></dd>

                    <dt class="col-sm-4 text-muted small">Category</dt>
                    <dd class="col-sm-8">{{ $product->category?->name ?? 'Uncategorized' }}</dd>

                    <dt class="col-sm-4 text-muted small">Regular Price</dt>
                    <dd class="col-sm-8 fw-semibold">{{ $currencySymbol }}{{ number_format((float) $product->regular_price, 2) }} / {{ $product->unit }}</dd>

                    <dt class="col-sm-4 text-muted small">Discount Price</dt>
                    <dd class="col-sm-8">
                        @if ($product->discount_price !== null)
                            <span class="fw-bold text-success">{{ $currencySymbol }}{{ number_format((float) $product->discount_price, 2) }}</span>
                        @else
                            <span class="text-muted">None</span>
                        @endif
                    </dd>

                    <dt class="col-sm-4 text-muted small">Description</dt>
                    <dd class="col-sm-8 text-muted">{{ $product->description ?: 'No description provided.' }}</dd>
                </dl>
            </div>

            <div class="card card-clean p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h6 class="fw-bold mb-0">Stock Management</h6>
                    @if ($product->stock_status === 'out_of_stock')
                        <span class="badge bg-danger">Out of Stock</span>
                    @elseif ($product->stock_status === 'low_stock')
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Low Stock</span>
                    @else
                        <span class="badge bg-success-subtle text-success border border-success-subtle">In Stock</span>
                    @endif
                </div>

                <form method="POST" action="{{ route('admin.products.update-stock', $product) }}" class="row g-3 align-items-end">
                    @csrf
                    @method('PATCH')

                    <div class="col-12 col-sm-4">
                        <label for="stock_quantity" class="form-label small fw-semibold">
                            Available Stock ({{ $product->unit }})
                        </label>
                        <input
                            type="number"
                            min="0"
                            step="1"
                            id="stock_quantity"
                            name="stock_quantity"
                            value="{{ old('stock_quantity', $product->stock_quantity) }}"
                            class="form-control @error('stock_quantity') is-invalid @enderror"
                            required
                        >
                        @error('stock_quantity')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-sm-4">
                        <label for="low_stock_threshold" class="form-label small fw-semibold">
                            Low Stock Alert At
                        </label>
                        <input
                            type="number"
                            min="0"
                            step="1"
                            id="low_stock_threshold"
                            name="low_stock_threshold"
                            value="{{ old('low_stock_threshold', $product->low_stock_threshold) }}"
                            class="form-control @error('low_stock_threshold') is-invalid @enderror"
                        >
                        @error('low_stock_threshold')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-sm-4">
                        <button type="submit" class="btn btn-emerald w-100">
                            <i class="bi bi-check2 me-1"></i> Update Stock
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
