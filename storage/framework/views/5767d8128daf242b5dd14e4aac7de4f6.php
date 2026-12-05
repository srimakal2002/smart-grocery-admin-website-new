<?php $__env->startSection('title', 'Order Confirmed'); ?>

<?php $__env->startSection('content'); ?>
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="card-store p-4 p-lg-5">
                <div class="text-center mb-4">
                    <span class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                        <i class="bi bi-check2-circle fs-1"></i>
                    </span>
                    <h3 class="fw-bold mb-1">Order Placed Successfully!</h3>
                    <p class="text-muted small mb-0">Order Reference: <strong class="text-dark">#<?php echo e($order->order_number); ?></strong></p>
                </div>

                <div class="border rounded-3 p-3 bg-light mb-4 small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Subtotal</span>
                        <span><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->subtotal, 2)); ?></span>
                    </div>
                    <?php if((float) $order->discount_amount > 0): ?>
                        <div class="d-flex justify-content-between mb-1 text-success fw-semibold">
                            <span>Coupon Discount <?php echo e($order->coupon ? '(' . $order->coupon->code . ')' : ''); ?></span>
                            <span>-<?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->discount_amount, 2)); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Delivery Charge</span>
                        <span><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->delivery_charge, 2)); ?></span>
                    </div>
                    <div class="d-flex justify-content-between pt-2 border-top fw-bold fs-6">
                        <span>Total Amount</span>
                        <span class="text-success"><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->total_amount, 2)); ?></span>
                    </div>
                </div>

                <h6 class="fw-bold mb-2">Ordered Items</h6>
                <ul class="list-group list-group-flush mb-4">
                    <?php $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li class="list-group-item px-0 d-flex justify-content-between small">
                            <span><?php echo e($item->product_name); ?> &times; <?php echo e($item->quantity); ?></span>
                            <span class="fw-semibold"><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $item->total_price, 2)); ?></span>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>

                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="<?php echo e(route('store.account.orders.show', $order)); ?>" class="btn btn-emerald">
                        <i class="bi bi-receipt me-1"></i> View Order Details
                    </a>
                    <a href="<?php echo e(route('store.catalog.index')); ?>" class="btn btn-outline-success">
                        Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/store/checkout/success.blade.php ENDPATH**/ ?>