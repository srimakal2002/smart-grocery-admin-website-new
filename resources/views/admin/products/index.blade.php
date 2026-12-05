@extends('admin.layouts.app')

@section('title', 'Product Management')
@section('page_title', 'Product Management')
@section('page_subtitle', 'Manage grocery catalog, pricing, images, and inventory stock')

@section('content')
    <!-- Page Header & Quick Stats -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Grocery Products</h4>
            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                <span>Total: <strong class="text-dark">{{ $stats['total'] }}</strong></span>
                <span>&middot;</span>
                <span class="text-success">Active: <strong>{{ $stats['active'] }}</strong></span>
                <span>&middot;</span>
                <span class="text-warning-emphasis">Low Stock: <strong>{{ $stats['lowStock'] }}</strong></span>
                <span>&middot;</span>
                <span class="text-danger">Out of Stock: <strong>{{ $stats['outOfStock'] }}</strong></span>
            </div>
        </div>

        <a href="{{ route('admin.products.create') }}" class="btn btn-emerald fw-semibold">
            <i class="bi bi-plus-lg me-1"></i> Add Product
        </a>
    </div>

    <!-- Search, Filters & Sorting -->
    <div class="card card-clean p-3 mb-4">
        <form method="GET" action="{{ route('admin.products.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-lg-3">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        class="form-control border-start-0"
                        placeholder="Search name or SKU..."
                    >
                </div>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <select name="category_id" class="form-select" aria-label="Filter by category">
                    <option value="">All Categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" {{ (string) $filters['category_id'] === (string) $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <select name="stock_status" class="form-select" aria-label="Filter by stock status">
                    <option value="all" {{ $filters['stock_status'] === 'all' ? 'selected' : '' }}>All Stock</option>
                    <option value="in_stock" {{ $filters['stock_status'] === 'in_stock' ? 'selected' : '' }}>In Stock</option>
                    <option value="low_stock" {{ $filters['stock_status'] === 'low_stock' ? 'selected' : '' }}>Low Stock</option>
                    <option value="out_of_stock" {{ $filters['stock_status'] === 'out_of_stock' ? 'selected' : '' }}>Out of Stock</option>
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <select name="status" class="form-select" aria-label="Filter by product status">
                    <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>All Statuses</option>
                    <option value="active" {{ $filters['status'] === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $filters['status'] === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <select name="sort" class="form-select" aria-label="Sort products">
                    <option value="latest" {{ $filters['sort'] === 'latest' ? 'selected' : '' }}>Sort: Latest</option>
                    <option value="price_asc" {{ $filters['sort'] === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                    <option value="price_desc" {{ $filters['sort'] === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                    <option value="stock_asc" {{ $filters['sort'] === 'stock_asc' ? 'selected' : '' }}>Stock: Low to High</option>
                </select>
            </div>

            <div class="col-12 col-lg-auto d-flex gap-2">
                <button type="submit" class="btn btn-emerald px-3">Apply</button>
                @if ($filters['search'] !== '' || $filters['category_id'] !== '' || $filters['stock_status'] !== 'all' || $filters['status'] !== 'all' || $filters['sort'] !== 'latest')
                    <a href="{{ route('admin.products.index') }}" class="btn btn-light border">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Products Table -->
    <div class="card card-clean overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover table-clean mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="width: 78px;">Image</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>SKU</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php
                            $stockStatus = $product->stock_status;
                        @endphp
                        <tr class="{{ $stockStatus === 'out_of_stock' ? 'table-danger' : ($stockStatus === 'low_stock' ? 'table-warning' : '') }}">
                            <td class="ps-4">
                                @if ($product->primary_image_url)
                                    <img
                                        src="{{ $product->primary_image_url }}"
                                        alt="{{ $product->name }}"
                                        class="rounded border bg-white object-fit-cover"
                                        style="width: 48px; height: 48px;"
                                    >
                                @else
                                    <div class="rounded bg-success-subtle text-success d-flex align-items-center justify-content-center border border-success-subtle"
                                         style="width: 48px; height: 48px;">
                                        <i class="bi bi-box-seam fs-5"></i>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.products.show', $product) }}" class="fw-semibold text-dark text-decoration-none">
                                    {{ $product->name }}
                                </a>
                                <div class="small text-muted">Unit: {{ $product->unit }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ $product->category?->name ?? 'Uncategorized' }}
                                </span>
                            </td>
                            <td>
                                <code class="bg-light text-dark px-2 py-1 rounded border small">{{ $product->sku }}</code>
                            </td>
                            <td>
                                @if ($product->discount_price !== null)
                                    <div class="fw-bold text-success">{{ $currencySymbol }}{{ number_format((float) $product->discount_price, 2) }}</div>
                                    <small class="text-muted text-decoration-line-through">{{ $currencySymbol }}{{ number_format((float) $product->regular_price, 2) }}</small>
                                @else
                                    <div class="fw-semibold">{{ $currencySymbol }}{{ number_format((float) $product->regular_price, 2) }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($stockStatus === 'out_of_stock')
                                        <span class="badge bg-danger">Out of Stock (0)</span>
                                    @elseif ($stockStatus === 'low_stock')
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                            Low: {{ $product->stock_quantity }} {{ $product->unit }}
                                        </span>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            {{ $product->stock_quantity }} {{ $product->unit }}
                                        </span>
                                    @endif

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-light border py-0 px-2"
                                        title="Update Stock"
                                        data-bs-toggle="modal"
                                        data-bs-target="#quickStockModal"
                                        data-action="{{ route('admin.products.update-stock', $product) }}"
                                        data-product-name="{{ $product->name }}"
                                        data-stock-quantity="{{ $product->stock_quantity }}"
                                        data-low-threshold="{{ $product->low_stock_threshold }}"
                                        data-unit="{{ $product->unit }}"
                                    >
                                        <i class="bi bi-sliders2"></i>
                                    </button>
                                </div>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.products.toggle-status', $product) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="btn btn-sm {{ $product->status === 'active' ? 'btn-outline-success' : 'btn-outline-secondary' }}"
                                        title="Click to toggle status"
                                    >
                                        @if ($product->status === 'active')
                                            <i class="bi bi-check-circle me-1"></i>Active
                                        @else
                                            <i class="bi bi-pause-circle me-1"></i>Inactive
                                        @endif
                                    </button>
                                </form>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('admin.products.show', $product) }}"
                                       class="btn btn-sm btn-light border"
                                       title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('admin.products.edit', $product) }}"
                                       class="btn btn-sm btn-outline-success"
                                       title="Edit Product">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            title="Delete Product"
                                            data-confirm-form="#delete-product-{{ $product->id }}"
                                            data-confirm-message="Are you sure you want to delete &quot;{{ $product->name }}&quot;? All product images will also be removed.">
                                        <i class="bi bi-trash"></i>
                                    </button>

                                    <form id="delete-product-{{ $product->id }}"
                                          method="POST"
                                          action="{{ route('admin.products.destroy', $product) }}"
                                          class="d-none">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-box-seam fs-2 d-block mb-2 text-success opacity-50"></i>
                                <div class="fw-semibold text-dark mb-1">No products found</div>
                                <p class="small mb-3">Adjust your filters or add your first grocery product.</p>
                                <a href="{{ route('admin.products.create') }}" class="btn btn-emerald btn-sm">
                                    <i class="bi bi-plus-lg me-1"></i> Add Product
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="px-4 py-3 border-top bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Showing {{ $products->firstItem() }} to {{ $products->lastItem() }} of {{ $products->total() }} products
                </div>
                <div>
                    {{ $products->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- Quick Stock Update Modal -->
    <div class="modal fade" id="quickStockModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="quickStockForm" method="POST" action="#" class="modal-content border-0 shadow">
                @csrf
                @method('PATCH')
                <div class="modal-header bg-success-subtle border-bottom-0">
                    <h5 class="modal-title fw-bold text-success">
                        <i class="bi bi-boxes me-2"></i>Update Inventory Stock
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Updating stock for: <strong class="text-dark" id="qsProductName"></strong>
                    </p>
                    <div class="mb-3">
                        <label for="qsStockQuantity" class="form-label small fw-semibold">
                            Available Stock (<span id="qsUnitLabel"></span>) <span class="text-danger">*</span>
                        </label>
                        <input
                            type="number"
                            id="qsStockQuantity"
                            name="stock_quantity"
                            min="0"
                            step="1"
                            class="form-control"
                            required
                        >
                    </div>
                    <div>
                        <label for="qsLowStockThreshold" class="form-label small fw-semibold">
                            Low Stock Alert Threshold
                        </label>
                        <input
                            type="number"
                            id="qsLowStockThreshold"
                            name="low_stock_threshold"
                            min="0"
                            step="1"
                            class="form-control"
                        >
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-emerald">Save Stock</button>
                </div>
            </form>
        </div>
    </div>
@endsection
