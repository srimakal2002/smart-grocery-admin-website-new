@extends('store.layouts.app')

@section('title', $product->name)

@section('content')
    <nav aria-label="breadcrumb" class="mb-3 small">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('store.catalog.index') }}" class="text-success text-decoration-none">Shop</a></li>
            @if ($product->category)
                <li class="breadcrumb-item">
                    <a href="{{ route('store.catalog.index', ['category' => $product->category->slug]) }}" class="text-success text-decoration-none">
                        {{ $product->category->name }}
                    </a>
                </li>
            @endif
            <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
        </ol>
    </nav>

    <div class="card-store p-4 p-lg-5 mb-5">
        <div class="row g-4 align-items-start">
            <div class="col-12 col-lg-5">
                <div class="fm-pdp-stage mb-3">
                    @if ($product->primary_image_url)
                        <img id="mainProductImage" src="{{ $product->primary_image_url }}" alt="{{ $product->name }}" referrerpolicy="no-referrer">
                    @else
                        <div class="fm-product-fallback">
                            <i class="bi bi-basket2 display-4"></i>
                            <span>{{ $product->category?->name ?? 'FreshMart' }}</span>
                        </div>
                    @endif
                </div>

                @if ($product->images->count() > 1)
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($product->images as $img)
                            <button type="button"
                                    class="p-0 border rounded-3 overflow-hidden bg-white product-thumb-btn"
                                    style="width: 64px; height: 64px;"
                                    data-src="{{ $img->image_url }}">
                                <img src="{{ $img->image_url }}" alt="{{ $product->name }}" class="w-100 h-100 object-fit-cover" referrerpolicy="no-referrer">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="col-12 col-lg-7">
                <div class="small text-muted mb-2">
                    {{ $product->category?->name ?? 'Grocery' }} &middot; SKU: <span class="fm-tabular">{{ $product->sku }}</span>
                </div>

                <h1 class="fm-display-title h2 mb-2">{{ $product->name }}</h1>

                <div class="d-flex align-items-baseline gap-3 mb-3 fm-tabular">
                    <span class="fs-3 fw-bold text-success">{{ $currencySymbol }}{{ number_format($product->effective_price, 2) }}</span>
                    @if ($product->discount_price !== null && (float) $product->discount_price < (float) $product->regular_price)
                        <span class="fs-5 text-muted text-decoration-line-through">{{ $currencySymbol }}{{ number_format((float) $product->regular_price, 2) }}</span>
                    @endif
                    <span class="small text-muted">per {{ $product->unit }}</span>
                </div>

                <div class="small mb-4 fm-tabular">
                    @if ($product->stock_quantity > $product->low_stock_threshold)
                        <span class="text-success fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> In Stock ({{ $product->stock_quantity }} available)
                        </span>
                    @elseif ($product->stock_quantity > 0)
                        <span class="text-warning-emphasis fw-semibold">
                            <i class="bi bi-exclamation-circle me-1"></i> Low Stock ({{ $product->stock_quantity }} left)
                        </span>
                    @else
                        <span class="text-danger fw-semibold">
                            <i class="bi bi-x-circle me-1"></i> Out of Stock
                        </span>
                    @endif
                </div>

                @if (filled($product->description))
                    <p class="text-muted mb-4">{{ $product->description }}</p>
                @endif

                @if ($product->stock_quantity > 0)
                    <form method="POST" action="{{ route('store.cart.add') }}" class="row g-2 align-items-center">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <div class="col-4 col-sm-3">
                            <label for="detailQty" class="visually-hidden">Quantity</label>
                            <input
                                type="number"
                                id="detailQty"
                                name="quantity"
                                value="1"
                                min="1"
                                max="{{ $product->stock_quantity }}"
                                class="form-control fm-tabular"
                            >
                        </div>
                        <div class="col-8 col-sm-6">
                            <button type="submit" class="btn btn-emerald w-100 py-2">
                                <i class="bi bi-cart-plus me-1"></i> Add to Cart
                            </button>
                        </div>
                    </form>
                @else
                    <div class="alert alert-light border text-muted small mb-0">
                        This item is currently out of stock. Check back soon.
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($relatedProducts->isNotEmpty())
        <h5 class="fm-display-title mb-3">More from {{ $product->category?->name }}</h5>
        <div class="row g-4">
            @foreach ($relatedProducts as $related)
                <div class="col-12 col-sm-6 col-lg-3">
                    <article class="fm-product-card">
                        <a href="{{ route('store.products.show', $related) }}" class="fm-product-media">
                            @if ($related->primary_image_url)
                                <img src="{{ $related->primary_image_url }}" alt="{{ $related->name }}" referrerpolicy="no-referrer">
                            @else
                                <div class="fm-product-fallback">
                                    <i class="bi bi-basket2 fs-2"></i>
                                    <span>{{ $related->category?->name ?? 'FreshMart' }}</span>
                                </div>
                            @endif
                        </a>
                        <div class="fm-product-body">
                            <a href="{{ route('store.products.show', $related) }}" class="fm-product-title">{{ $related->name }}</a>
                            <div class="mt-auto fm-product-price fm-tabular">{{ $currencySymbol }}{{ number_format($related->effective_price, 2) }}</div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    @endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const mainImg = document.getElementById('mainProductImage');
    document.querySelectorAll('.product-thumb-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (mainImg && btn.dataset.src) {
                mainImg.src = btn.dataset.src;
            }
        });
    });
});
</script>
@endpush
