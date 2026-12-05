<?php $__env->startSection('title', $activeCategory ? $activeCategory->name : 'Fresh Groceries Online'); ?>

<?php $__env->startSection('content'); ?>
    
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
                    <?php echo e($siteSettings['site_tagline'] ?? 'Fresh organic groceries delivered daily to your doorstep.'); ?>

                    <?php if(!empty($siteSettings['free_delivery_min_amount']) && (float) $siteSettings['free_delivery_min_amount'] > 0): ?>
                        Free delivery on orders above <span class="fw-semibold text-dark fm-tabular"><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $siteSettings['free_delivery_min_amount'], 2)); ?></span>.
                    <?php endif; ?>
                </p>

                <form method="GET" action="<?php echo e(route('store.catalog.index')); ?>" class="row g-2 align-items-center">
                    <?php if($filters['category'] !== ''): ?>
                        <input type="hidden" name="category" value="<?php echo e($filters['category']); ?>">
                    <?php endif; ?>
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
                                value="<?php echo e($filters['search']); ?>"
                                class="form-control border-start-0"
                                placeholder="Search spinach, mangoes, rice, milk..."
                            >
                        </div>
                    </div>
                    <div class="col-7 col-md-4">
                        <label for="catalogSortSelect" class="visually-hidden">Sort products</label>
                        <select id="catalogSortSelect" name="sort" class="form-select">
                            <option value="latest" <?php echo e($filters['sort'] === 'latest' ? 'selected' : ''); ?>>Latest Arrivals</option>
                            <option value="price_asc" <?php echo e($filters['sort'] === 'price_asc' ? 'selected' : ''); ?>>Price: Low to High</option>
                            <option value="price_desc" <?php echo e($filters['sort'] === 'price_desc' ? 'selected' : ''); ?>>Price: High to Low</option>
                            <option value="name_asc" <?php echo e($filters['sort'] === 'name_asc' ? 'selected' : ''); ?>>Name: A to Z</option>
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
                        <img src="<?php echo e(asset('assets/store/images/spinach.jpg')); ?>" alt="Fresh organic baby spinach in stoneware bowl" referrerpolicy="no-referrer">
                    </div>
                    <div class="fm-mosaic-tile">
                        <img src="<?php echo e(asset('assets/store/images/mangoes.jpg')); ?>" alt="Ripe golden Alphonso mangoes" referrerpolicy="no-referrer">
                    </div>
                    <div class="fm-mosaic-tile">
                        <img src="<?php echo e(asset('assets/store/images/tomatoes.jpg')); ?>" alt="Vine-ripened heirloom tomatoes" referrerpolicy="no-referrer">
                    </div>
                </div>
            </div>
        </div>
    </section>

    
    <section class="mb-5">
        <div class="fm-filter-bar mb-4">
            <div class="fm-filter-tabs" role="navigation" aria-label="Grocery Categories">
                <a href="<?php echo e(route('store.catalog.index', array_filter(['search' => $filters['search'], 'sort' => $filters['sort']]))); ?>"
                   class="fm-filter-tab <?php echo e($filters['category'] === '' ? 'active' : ''); ?>">
                    All Groceries
                </a>
                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('store.catalog.index', array_filter(['category' => $category->slug, 'search' => $filters['search'], 'sort' => $filters['sort']]))); ?>"
                       class="fm-filter-tab <?php echo e($filters['category'] === $category->slug ? 'active' : ''); ?>">
                        <?php echo e($category->name); ?> (<?php echo e($category->products_count); ?>)
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <div class="small text-muted fm-tabular">
                <?php echo e($products->total()); ?> <?php echo e(Str::plural('item', $products->total())); ?> available
            </div>
        </div>

        <?php if($products->isEmpty()): ?>
            <div class="card-store p-5 text-center">
                <i class="bi bi-search display-6 text-success opacity-50 d-block mb-3"></i>
                <h5 class="fw-bold mb-1">No matching grocery items found</h5>
                <p class="text-muted small mb-3">Try clearing your search or switching to another category.</p>
                <div>
                    <a href="<?php echo e(route('store.catalog.index')); ?>" class="btn btn-outline-success btn-sm">
                        Reset Filters
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <article class="fm-product-card">
                            <a href="<?php echo e(route('store.products.show', $product)); ?>" class="fm-product-media">
                                <?php if($product->primary_image_url): ?>
                                    <img src="<?php echo e($product->primary_image_url); ?>" alt="<?php echo e($product->name); ?>" referrerpolicy="no-referrer">
                                <?php else: ?>
                                    <div class="fm-product-fallback">
                                        <i class="bi bi-basket2 fs-2"></i>
                                        <span><?php echo e($product->category?->name ?? 'FreshMart'); ?></span>
                                    </div>
                                <?php endif; ?>
                            </a>

                            <div class="fm-product-body">
                                <div class="fm-product-meta">
                                    <?php echo e($product->category?->name ?? 'Grocery'); ?> &middot; Per <?php echo e($product->unit); ?>

                                    <?php if($product->discount_price !== null && (float) $product->discount_price < (float) $product->regular_price): ?>
                                        <?php
                                            $pctOff = round((($product->regular_price - $product->discount_price) / $product->regular_price) * 100);
                                        ?>
                                        &middot; <span class="text-success fw-semibold"><?php echo e($pctOff); ?>% off</span>
                                    <?php endif; ?>
                                </div>

                                <a href="<?php echo e(route('store.products.show', $product)); ?>" class="fm-product-title">
                                    <?php echo e($product->name); ?>

                                </a>

                                <div class="mt-auto">
                                    <div class="d-flex align-items-baseline gap-2 mb-3 fm-tabular">
                                        <span class="fm-product-price">
                                            <?php echo e($currencySymbol); ?><?php echo e(number_format($product->effective_price, 2)); ?>

                                        </span>
                                        <?php if($product->discount_price !== null && (float) $product->discount_price < (float) $product->regular_price): ?>
                                            <span class="small text-muted text-decoration-line-through">
                                                <?php echo e($currencySymbol); ?><?php echo e(number_format((float) $product->regular_price, 2)); ?>

                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if($product->stock_quantity > 0): ?>
                                        <form method="POST" action="<?php echo e(route('store.cart.add')); ?>">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="product_id" value="<?php echo e($product->id); ?>">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="btn btn-emerald btn-sm w-100 py-2">
                                                <i class="bi bi-cart-plus me-1"></i> Add to Cart
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-light border btn-sm w-100 py-2 text-muted" disabled>
                                            Out of Stock
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <div class="mt-4 d-flex justify-content-center">
                <?php echo e($products->links()); ?>

            </div>
        <?php endif; ?>
    </section>

    
    <section class="fm-promise-strip">
        <div class="row g-4">
            <div class="col-12 col-lg-4 fm-promise-item">
                <div class="fw-bold text-dark mb-1">01. Morning Farm Sourcing</div>
                <p class="small text-muted mb-0">Leafy greens, orchard fruits, and dairy restocked daily directly from regional partner farms.</p>
            </div>
            <div class="col-12 col-lg-4 fm-promise-item">
                <div class="fw-bold text-dark mb-1">02. Chilled Doorstep Dispatch</div>
                <p class="small text-muted mb-0">Temperature-checked packing ensures milk, produce, and perishables arrive crisp within <?php echo e($siteSettings['estimated_delivery_time'] ?? '30 - 45 mins'); ?>.</p>
            </div>
            <div class="col-12 col-lg-4 fm-promise-item">
                <div class="fw-bold text-dark mb-1">03. Flexible Payment Options</div>
                <p class="small text-muted mb-0">Pay seamlessly with verified Razorpay online payments or Cash on Delivery at your doorstep.</p>
            </div>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/store/catalog/index.blade.php ENDPATH**/ ?>