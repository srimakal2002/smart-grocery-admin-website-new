<?php $__env->startSection('title', $product->name); ?>

<?php $__env->startSection('content'); ?>
    <nav aria-label="breadcrumb" class="mb-3 small">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?php echo e(route('store.catalog.index')); ?>" class="text-success text-decoration-none">Shop</a></li>
            <?php if($product->category): ?>
                <li class="breadcrumb-item">
                    <a href="<?php echo e(route('store.catalog.index', ['category' => $product->category->slug])); ?>" class="text-success text-decoration-none">
                        <?php echo e($product->category->name); ?>

                    </a>
                </li>
            <?php endif; ?>
            <li class="breadcrumb-item active" aria-current="page"><?php echo e($product->name); ?></li>
        </ol>
    </nav>

    <div class="card-store p-4 p-lg-5 mb-5">
        <div class="row g-4 align-items-start">
            <div class="col-12 col-lg-5">
                <div class="fm-pdp-stage mb-3">
                    <?php if($product->primary_image_url): ?>
                        <img id="mainProductImage" src="<?php echo e($product->primary_image_url); ?>" alt="<?php echo e($product->name); ?>" referrerpolicy="no-referrer">
                    <?php else: ?>
                        <div class="fm-product-fallback">
                            <i class="bi bi-basket2 display-4"></i>
                            <span><?php echo e($product->category?->name ?? 'FreshMart'); ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if($product->images->count() > 1): ?>
                    <div class="d-flex flex-wrap gap-2">
                        <?php $__currentLoopData = $product->images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $img): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <button type="button"
                                    class="p-0 border rounded-3 overflow-hidden bg-white product-thumb-btn"
                                    style="width: 64px; height: 64px;"
                                    data-src="<?php echo e($img->image_url); ?>">
                                <img src="<?php echo e($img->image_url); ?>" alt="<?php echo e($product->name); ?>" class="w-100 h-100 object-fit-cover" referrerpolicy="no-referrer">
                            </button>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-12 col-lg-7">
                <div class="small text-muted mb-2">
                    <?php echo e($product->category?->name ?? 'Grocery'); ?> &middot; SKU: <span class="fm-tabular"><?php echo e($product->sku); ?></span>
                </div>

                <h1 class="fm-display-title h2 mb-2"><?php echo e($product->name); ?></h1>

                <div class="d-flex align-items-baseline gap-3 mb-3 fm-tabular">
                    <span class="fs-3 fw-bold text-success"><?php echo e($currencySymbol); ?><?php echo e(number_format($product->effective_price, 2)); ?></span>
                    <?php if($product->discount_price !== null && (float) $product->discount_price < (float) $product->regular_price): ?>
                        <span class="fs-5 text-muted text-decoration-line-through"><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $product->regular_price, 2)); ?></span>
                    <?php endif; ?>
                    <span class="small text-muted">per <?php echo e($product->unit); ?></span>
                </div>

                <div class="small mb-4 fm-tabular">
                    <?php if($product->stock_quantity > $product->low_stock_threshold): ?>
                        <span class="text-success fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> In Stock (<?php echo e($product->stock_quantity); ?> available)
                        </span>
                    <?php elseif($product->stock_quantity > 0): ?>
                        <span class="text-warning-emphasis fw-semibold">
                            <i class="bi bi-exclamation-circle me-1"></i> Low Stock (<?php echo e($product->stock_quantity); ?> left)
                        </span>
                    <?php else: ?>
                        <span class="text-danger fw-semibold">
                            <i class="bi bi-x-circle me-1"></i> Out of Stock
                        </span>
                    <?php endif; ?>
                </div>

                <?php if(filled($product->description)): ?>
                    <p class="text-muted mb-4"><?php echo e($product->description); ?></p>
                <?php endif; ?>

                <?php if($product->stock_quantity > 0): ?>
                    <form method="POST" action="<?php echo e(route('store.cart.add')); ?>" class="row g-2 align-items-center">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="product_id" value="<?php echo e($product->id); ?>">
                        <div class="col-4 col-sm-3">
                            <label for="detailQty" class="visually-hidden">Quantity</label>
                            <input
                                type="number"
                                id="detailQty"
                                name="quantity"
                                value="1"
                                min="1"
                                max="<?php echo e($product->stock_quantity); ?>"
                                class="form-control fm-tabular"
                            >
                        </div>
                        <div class="col-8 col-sm-6">
                            <button type="submit" class="btn btn-emerald w-100 py-2">
                                <i class="bi bi-cart-plus me-1"></i> Add to Cart
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-light border text-muted small mb-0">
                        This item is currently out of stock. Check back soon.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if($relatedProducts->isNotEmpty()): ?>
        <h5 class="fm-display-title mb-3">More from <?php echo e($product->category?->name); ?></h5>
        <div class="row g-4">
            <?php $__currentLoopData = $relatedProducts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $related): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="col-12 col-sm-6 col-lg-3">
                    <article class="fm-product-card">
                        <a href="<?php echo e(route('store.products.show', $related)); ?>" class="fm-product-media">
                            <?php if($related->primary_image_url): ?>
                                <img src="<?php echo e($related->primary_image_url); ?>" alt="<?php echo e($related->name); ?>" referrerpolicy="no-referrer">
                            <?php else: ?>
                                <div class="fm-product-fallback">
                                    <i class="bi bi-basket2 fs-2"></i>
                                    <span><?php echo e($related->category?->name ?? 'FreshMart'); ?></span>
                                </div>
                            <?php endif; ?>
                        </a>
                        <div class="fm-product-body">
                            <a href="<?php echo e(route('store.products.show', $related)); ?>" class="fm-product-title"><?php echo e($related->name); ?></a>
                            <div class="mt-auto fm-product-price fm-tabular"><?php echo e($currencySymbol); ?><?php echo e(number_format($related->effective_price, 2)); ?></div>
                        </div>
                    </article>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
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
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/store/catalog/show.blade.php ENDPATH**/ ?>