@extends('store.layouts.app')

@section('title', $activeCategory ? $activeCategory->name : 'Fresh Groceries Online')

@section('content')
    {{-- Section 1: Storefront Hero --}}
    <section class="fm-hero mb-5">
        <div class="row align-items-stretch g-4">
            <div class="col-12 col-lg-7 d-flex flex-column justify-content-center">
                <div class="fm-hero-kicker">
                    Farm-Fresh Harvest &middot; Daily Doorstep Delivery
                </div>
                <h1 class="fm-display-title fm-hero-title">
                    Seasonal produce &amp; pantry staples, delivered fresh.
                </h1>
                <p class="fm-hero-lead">
                    {{ $siteSettings['site_tagline'] ?? 'Fresh organic groceries delivered daily to your doorstep.' }}
                    @if (!empty($siteSettings['free_delivery_min_amount']) && (float) $siteSettings['free_delivery_min_amount'] > 0)
                        Free delivery on orders above <span class="fw-semibold text-dark fm-tabular">{{ $currencySymbol }}{{ number_format((float) $siteSettings['free_delivery_min_amount'], 2) }}</span>.
                    @endif
                </p>

                <form method="GET" action="{{ route('store.catalog.index') }}" class="row g-2 align-items-center">
                    @if ($filters['category'] !== '')
                        <input type="hidden" name="category" value="{{ $filters['category'] }}">
                    @endif
                    <div class="col-12 col-md-6">
                        <label for="catalogSearchInput" class="visually-hidden">Search products</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted">
                                <i class="bi bi-search"></i>
                            </span>
                            <input
                                id="catalogSearchInput"
                                type="text"
                                name="search"
                                value="{{ $filters['search'] }}"
                                class="form-control border-start-0"
                                placeholder="Search spinach, mangoes, rice, milk..."
                            >
                        </div>
                    </div>
                    <div class="col-7 col-md-4">
                        <label for="catalogSortSelect" class="visually-hidden">Sort products</label>
                        <select id="catalogSortSelect" name="sort" class="form-select">
                            <option value="latest" {{ $filters['sort'] === 'latest' ? 'selected' : '' }}>Latest Arrivals</option>
                            <option value="price_asc" {{ $filters['sort'] === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                            <option value="price_desc" {{ $filters['sort'] === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                            <option value="name_asc" {{ $filters['sort'] === 'name_asc' ? 'selected' : '' }}>Name: A to Z</option>
                        </select>
                    </div>
                    <div class="col-5 col-md-2">
                        <button type="submit" class="btn btn-emerald w-100">Search</button>
                    </div>
                </form>
            </div>

            <div class="col-12 col-lg-5">
                <div class="fm-hero-mosaic">
                    <div class="fm-mosaic-tile fm-mosaic-tile--tall">
                        <img src="{{ asset('assets/store/images/spinach.jpg') }}" alt="Fresh organic baby spinach in stoneware bowl" referrerpolicy="no-referrer">
                    </div>
                    <div class="fm-mosaic-tile">
                        <img src="{{ asset('assets/store/images/mangoes.jpg') }}" alt="Ripe golden Alphonso mangoes" referrerpolicy="no-referrer">
                    </div>
                    <div class="fm-mosaic-tile">
                        <img src="{{ asset('assets/store/images/tomatoes.jpg') }}" alt="Vine-ripened heirloom tomatoes" referrerpolicy="no-referrer">
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 2: Category Filter & Featured Product Grid --}}
    <section class="mb-5">
        <div class="fm-filter-bar mb-4">
            <div class="fm-filter-tabs" role="navigation" aria-label="Grocery Categories">
                <a href="{{ route('store.catalog.index', array_filter(['search' => $filters['search'], 'sort' => $filters['sort']])) }}"
                   class="fm-filter-tab {{ $filters['category'] === '' ? 'active' : '' }}">
                    All Groceries
                </a>
                @foreach ($categories as $category)
                    <a href="{{ route('store.catalog.index', array_filter(['category' => $category->slug, 'search' => $filters['search'], 'sort' => $filters['sort']])) }}"
                       class="fm-filter-tab {{ $filters['category'] === $category->slug ? 'active' : '' }}">
                        {{ $category->name }} ({{ $category->products_count }})
                    </a>
                @endforeach
            </div>

            <div class="small text-muted fm-tabular">
                {{ $products->total() }} {{ Str::plural('item', $products->total()) }} available
            </div>
        </div>

        @if ($products->isEmpty())
            <div class="card-store p-5 text-center">
                <i class="bi bi-search display-6 text-success opacity-50 d-block mb-3"></i>
                <h5 class="fw-bold mb-1">No matching grocery items found</h5>
                <p class="text-muted small mb-3">Try clearing your search or switching to another category.</p>
                <div>
                    <a href="{{ route('store.catalog.index') }}" class="btn btn-outline-success btn-sm">
                        Reset Filters
                    </a>
                </div>
            </div>
        @else
            <div class="row g-4">
                @foreach ($products as $product)
                    <div class="col-12 col-sm-6 col-lg-3">
                        <article class="fm-product-card">
                            <a href="{{ route('store.products.show', $product) }}" class="fm-product-media">
                                @if ($product->primary_image_url)
                                    <img src="{{ $product->primary_image_url }}" alt="{{ $product->name }}" referrerpolicy="no-referrer">
                                @else
                                    <div class="fm-product-fallback">
                                        <i class="bi bi-basket2 fs-2"></i>
                                        <span>{{ $product->category?->name ?? 'FreshMart' }}</span>
                                    </div>
                                @endif
                            </a>

                            <div class="fm-product-body">
                                <div class="fm-product-meta">
                                    {{ $product->category?->name ?? 'Grocery' }} &middot; Per {{ $product->unit }}
                                    @if ($product->discount_price !== null && (float) $product->discount_price < (float) $product->regular_price)
                                        @php
                                            $pctOff = round((($product->regular_price - $product->discount_price) / $product->regular_price) * 100);
                                        @endphp
                                        &middot; <span class="text-success fw-semibold">{{ $pctOff }}% off</span>
                                    @endif
                                </div>

                                <a href="{{ route('store.products.show', $product) }}" class="fm-product-title">
                                    {{ $product->name }}
                                </a>

                                <div class="mt-auto">
                                    <div class="d-flex align-items-baseline gap-2 mb-3 fm-tabular">
                                        <span class="fm-product-price">
                                            {{ $currencySymbol }}{{ number_format($product->effective_price, 2) }}
                                        </span>
                                        @if ($product->discount_price !== null && (float) $product->discount_price < (float) $product->regular_price)
                                            <span class="small text-muted text-decoration-line-through">
                                                {{ $currencySymbol }}{{ number_format((float) $product->regular_price, 2) }}
                                            </span>
                                        @endif
                                    </div>

                                    @if ($product->stock_quantity > 0)
                                        <form method="POST" action="{{ route('store.cart.add') }}">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="btn btn-emerald btn-sm w-100 py-2">
                                                <i class="bi bi-cart-plus me-1"></i> Add to Cart
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" class="btn btn-light border btn-sm w-100 py-2 text-muted" disabled>
                                            Out of Stock
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 d-flex justify-content-center">
                {{ $products->links() }}
            </div>
        @endif
    </section>

    {{-- Section 3: Sourcing & Delivery Trust Strip --}}
    <section class="fm-promise-strip">
        <div class="row g-4">
            <div class="col-12 col-lg-4 fm-promise-item">
                <div class="fw-bold text-dark mb-1">01. Morning Farm Sourcing</div>
                <p class="small text-muted mb-0">Leafy greens, orchard fruits, and dairy restocked daily directly from regional partner farms.</p>
            </div>
            <div class="col-12 col-lg-4 fm-promise-item">
                <div class="fw-bold text-dark mb-1">02. Chilled Doorstep Dispatch</div>
                <p class="small text-muted mb-0">Temperature-checked packing ensures milk, produce, and perishables arrive crisp within {{ $siteSettings['estimated_delivery_time'] ?? '30 - 45 mins' }}.</p>
            </div>
            <div class="col-12 col-lg-4 fm-promise-item">
                <div class="fw-bold text-dark mb-1">03. Flexible Payment Options</div>
                <p class="small text-muted mb-0">Pay seamlessly with verified Razorpay online payments or Cash on Delivery at your doorstep.</p>
            </div>
        </div>
    </section>
@endsection
