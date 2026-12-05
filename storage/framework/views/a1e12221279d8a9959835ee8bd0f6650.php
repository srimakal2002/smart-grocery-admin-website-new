<?php $__env->startSection('title', 'Shopping Cart'); ?>

<?php $__env->startSection('content'); ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-1">Your Shopping Cart</h3>
            <p class="text-muted small mb-0">Review your grocery items and apply promotional coupon codes before checkout.</p>
        </div>
        <?php if(!empty($estimatedDeliveryTime) && $deliveryEnabled): ?>
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                <i class="bi bi-truck me-1"></i> Est. Delivery: <?php echo e($estimatedDeliveryTime); ?>

            </span>
        <?php endif; ?>
    </div>

    <?php if(empty($items)): ?>
        <div class="card-store p-5 text-center">
            <i class="bi bi-cart-x display-5 text-success opacity-50 d-block mb-3"></i>
            <h5 class="fw-bold mb-1">Your grocery cart is empty</h5>
            <p class="text-muted small mb-3">Add fresh produce, dairy, or pantry essentials to get started.</p>
            <div>
                <a href="<?php echo e(route('store.catalog.index')); ?>" class="btn btn-emerald btn-sm fw-semibold">
                    <i class="bi bi-shop me-1"></i> Browse Groceries
                </a>
            </div>
        </div>
    <?php else: ?>
        <?php if(!$deliveryEnabled): ?>
            <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
                <i class="bi bi-slash-circle-fill"></i>
                <div>Delivery service is currently paused. Checkout is temporarily unavailable.</div>
            </div>
        <?php elseif($belowMinimumOrder): ?>
            <div class="alert alert-warning d-flex align-items-center gap-2 mb-4">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>
                    Minimum order subtotal is <strong><?php echo e($currencySymbol); ?><?php echo e(number_format($minOrderAmount, 2)); ?></strong>.
                    Add <strong><?php echo e($currencySymbol); ?><?php echo e(number_format($minOrderAmount - $subtotal, 2)); ?></strong> more to proceed to checkout.
                </div>
            </div>
        <?php elseif($qualifiesForFreeDelivery): ?>
            <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
                <i class="bi bi-truck"></i>
                <div>You unlocked <strong>FREE Delivery</strong> on this order!</div>
            </div>
        <?php elseif($freeDeliveryMinAmount > 0): ?>
            <div class="alert alert-info d-flex align-items-center gap-2 mb-4">
                <i class="bi bi-info-circle-fill"></i>
                <div>
                    Add <strong><?php echo e($currencySymbol); ?><?php echo e(number_format($freeDeliveryMinAmount - $subtotal, 2)); ?></strong> more for free delivery!
                </div>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-12 col-lg-8">
                <div class="card-store overflow-hidden">
                    <form method="POST" action="<?php echo e(route('store.cart.update')); ?>">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('PATCH'); ?>

                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="bg-light small text-uppercase text-muted">
                                    <tr>
                                        <th class="ps-4">Product</th>
                                        <th>Unit Price</th>
                                        <th style="width: 140px;">Quantity</th>
                                        <th class="text-end">Total</th>
                                        <th class="text-end pe-4">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php ($product = $item['product']); ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center gap-3">
                                                    <?php if($product->primary_image_url): ?>
                                                        <img src="<?php echo e($product->primary_image_url); ?>" alt="<?php echo e($product->name); ?>"
                                                             class="rounded border object-fit-cover" style="width: 52px; height: 52px;">
                                                    <?php else: ?>
                                                        <div class="rounded bg-success-subtle text-success d-flex align-items-center justify-content-center border border-success-subtle"
                                                             style="width: 52px; height: 52px;">
                                                            <i class="bi bi-box-seam"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <div class="fw-semibold"><?php echo e($product->name); ?></div>
                                                        <div class="small text-muted">Unit: <?php echo e($product->unit); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo e($currencySymbol); ?><?php echo e(number_format($item['unit_price'], 2)); ?></td>
                                            <td>
                                                <input
                                                    type="number"
                                                    name="quantities[<?php echo e($product->id); ?>]"
                                                    value="<?php echo e($item['quantity']); ?>"
                                                    min="0"
                                                    max="<?php echo e($product->stock_quantity); ?>"
                                                    class="form-control form-control-sm"
                                                >
                                            </td>
                                            <td class="text-end fw-semibold">
                                                <?php echo e($currencySymbol); ?><?php echo e(number_format($item['line_total'], 2)); ?>

                                            </td>
                                            <td class="text-end pe-4">
                                                <button type="submit"
                                                        form="remove-cart-item-<?php echo e($product->id); ?>"
                                                        class="btn btn-sm btn-outline-danger"
                                                        title="Remove item">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="p-3 bg-light border-top d-flex justify-content-end">
                            <button type="submit" class="btn btn-outline-success btn-sm fw-semibold">
                                <i class="bi bi-arrow-repeat me-1"></i> Update Quantities
                            </button>
                        </div>
                    </form>
                </div>

                <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <form id="remove-cart-item-<?php echo e($item['product']->id); ?>"
                          method="POST"
                          action="<?php echo e(route('store.cart.remove', $item['product'])); ?>"
                          class="d-none">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('DELETE'); ?>
                    </form>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card-store p-4 mb-4">
                    <h6 class="fw-bold mb-3">Have a Coupon Code?</h6>

                    <div id="couponFeedback" class="small mb-2 d-none"></div>

                    <div id="appliedCouponBanner" class="alert alert-success py-2 px-3 d-flex justify-content-between align-items-center mb-3 <?php echo e($appliedCoupon ? '' : 'd-none'); ?>">
                        <div class="small">
                            <i class="bi bi-ticket-perforated-fill me-1"></i>
                            Applied: <strong id="appliedCouponCode"><?php echo e($appliedCoupon?->code); ?></strong>
                        </div>
                        <form id="removeCouponForm" method="POST" action="<?php echo e(route('store.cart.coupon.remove')); ?>">
                            <?php echo csrf_field(); ?>
                            <?php echo method_field('DELETE'); ?>
                            <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none p-0 fw-semibold">
                                Remove
                            </button>
                        </form>
                    </div>

                    <form id="applyCouponForm" method="POST" action="<?php echo e(route('store.cart.coupon.apply')); ?>">
                        <?php echo csrf_field(); ?>
                        <div class="input-group">
                            <input
                                type="text"
                                name="coupon_code"
                                id="couponCodeInput"
                                value="<?php echo e(old('coupon_code')); ?>"
                                class="form-control text-uppercase <?php $__errorArgs = ['coupon_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                placeholder="Enter coupon code"
                                required
                            >
                            <button type="submit" class="btn btn-emerald fw-semibold">Apply</button>
                        </div>
                        <?php $__errorArgs = ['coupon_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <div class="text-danger small mt-1"><?php echo e($message); ?></div>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </form>
                </div>

                <div class="card-store p-4">
                    <h6 class="fw-bold mb-3 pb-2 border-bottom">Order Summary</h6>

                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-semibold" id="summarySubtotal"><?php echo e($currencySymbol); ?><?php echo e(number_format($subtotal, 2)); ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2 small text-success <?php echo e($discountAmount > 0 ? '' : 'd-none'); ?>" id="summaryDiscountRow">
                        <span>Coupon Discount</span>
                        <span class="fw-semibold" id="summaryDiscount">-<?php echo e($currencySymbol); ?><?php echo e(number_format($discountAmount, 2)); ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-3 small">
                        <span class="text-muted">Delivery Charge</span>
                        <span class="fw-semibold" id="summaryDelivery">
                            <?php if($qualifiesForFreeDelivery): ?>
                                <span class="text-success">FREE</span>
                            <?php else: ?>
                                <?php echo e($currencySymbol); ?><?php echo e(number_format($deliveryCharge, 2)); ?>

                            <?php endif; ?>
                        </span>
                    </div>

                    <div class="d-flex justify-content-between pt-3 border-top mb-4">
                        <span class="fw-bold">Order Total</span>
                        <span class="fw-bold fs-5 text-success" id="summaryTotal"><?php echo e($currencySymbol); ?><?php echo e(number_format($total, 2)); ?></span>
                    </div>

                    <?php if($deliveryEnabled && !$belowMinimumOrder): ?>
                        <a href="<?php echo e(route('store.checkout.index')); ?>" class="btn btn-emerald w-100 fw-semibold py-2">
                            Proceed to Checkout <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary w-100 fw-semibold py-2" disabled>
                            Checkout Unavailable
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const applyForm = document.getElementById('applyCouponForm');
    const removeForm = document.getElementById('removeCouponForm');
    const feedbackEl = document.getElementById('couponFeedback');
    const bannerEl = document.getElementById('appliedCouponBanner');
    const appliedCodeEl = document.getElementById('appliedCouponCode');
    const discountRow = document.getElementById('summaryDiscountRow');
    const discountEl = document.getElementById('summaryDiscount');
    const subtotalEl = document.getElementById('summarySubtotal');
    const totalEl = document.getElementById('summaryTotal');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const showFeedback = (message, isSuccess) => {
        if (!feedbackEl) return;
        feedbackEl.className = `small mb-2 alert ${isSuccess ? 'alert-success' : 'alert-danger'} py-2 px-3`;
        feedbackEl.textContent = message;
        feedbackEl.classList.remove('d-none');
    };

    const syncTotals = (data) => {
        const cur = data.currency_symbol || '₹';
        if (subtotalEl) subtotalEl.textContent = `${cur}${Number(data.subtotal).toFixed(2)}`;
        if (totalEl) totalEl.textContent = `${cur}${Number(data.total_amount).toFixed(2)}`;
        if (discountRow && discountEl) {
            if (Number(data.discount_amount) > 0) {
                discountEl.textContent = `-${cur}${Number(data.discount_amount).toFixed(2)}`;
                discountRow.classList.remove('d-none');
            } else {
                discountRow.classList.add('d-none');
            }
        }
    };

    if (applyForm) {
        applyForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const codeInput = document.getElementById('couponCodeInput');
            const code = codeInput ? codeInput.value.trim() : '';
            if (!code) {
                showFeedback('Please enter a coupon code.', false);
                return;
            }

            try {
                const res = await fetch(applyForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ coupon_code: code }),
                });

                const data = await res.json();
                if (!res.ok || !data.success) {
                    showFeedback(data.message || 'Unable to apply coupon.', false);
                    return;
                }

                showFeedback(data.message, true);
                if (appliedCodeEl && bannerEl) {
                    appliedCodeEl.textContent = data.coupon.code;
                    bannerEl.classList.remove('d-none');
                }
                syncTotals(data);
            } catch {
                applyForm.submit();
            }
        });
    }

    if (removeForm) {
        removeForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const res = await fetch(removeForm.action, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    bannerEl?.classList.add('d-none');
                    showFeedback(data.message, true);
                    syncTotals(data);
                }
            } catch {
                removeForm.submit();
            }
        });
    }
});
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/store/cart/index.blade.php ENDPATH**/ ?>