<?php $__env->startSection('title', 'Order #' . $order->order_number); ?>

<?php $__env->startSection('content'); ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-1">Order #<?php echo e($order->order_number); ?></h3>
            <p class="text-muted small mb-0">Placed on <?php echo e($order->ordered_at?->format('d M Y, h:i A')); ?></p>
        </div>
        <div class="d-flex gap-2">
            <?php if($order->payment_method === 'razorpay' && $order->payment_status !== 'paid' && $order->order_status !== 'cancelled'): ?>
                <a href="<?php echo e(route('store.checkout.razorpay', $order)); ?>" class="btn btn-emerald btn-sm fw-semibold">
                    <i class="bi bi-credit-card me-1"></i> Complete Razorpay Payment
                </a>
            <?php endif; ?>
            <a href="<?php echo e(route('store.account.orders')); ?>" class="btn btn-light border btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Orders
            </a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <div class="card-store overflow-hidden mb-4">
                <div class="p-3 bg-light border-bottom fw-bold small text-uppercase text-muted">
                    Ordered Products
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <tbody>
                            <?php $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-3">
                                            <?php if($item->product?->primary_image_url): ?>
                                                <img src="<?php echo e($item->product->primary_image_url); ?>" alt="<?php echo e($item->product_name); ?>"
                                                     class="rounded border object-fit-cover" style="width: 48px; height: 48px;">
                                            <?php else: ?>
                                                <div class="rounded bg-success-subtle text-success d-flex align-items-center justify-content-center border border-success-subtle"
                                                     style="width: 48px; height: 48px;">
                                                    <i class="bi bi-box-seam"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="fw-semibold"><?php echo e($item->product_name); ?></div>
                                                <div class="small text-muted">SKU: <?php echo e($item->sku); ?> &bull; Qty: <?php echo e($item->quantity); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small text-muted text-end">
                                        <?php echo e($currencySymbol); ?><?php echo e(number_format((float) $item->unit_price, 2)); ?> &times; <?php echo e($item->quantity); ?>

                                    </td>
                                    <td class="fw-semibold text-end pe-4">
                                        <?php echo e($currencySymbol); ?><?php echo e(number_format((float) $item->total_price, 2)); ?>

                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-store p-4">
                <h6 class="fw-bold mb-2">Delivery Address</h6>
                <?php ($addr = $order->shipping_address_snapshot ?? []); ?>
                <div class="small">
                    <div class="fw-semibold"><?php echo e($addr['recipient_name'] ?? $order->user?->name); ?></div>
                    <?php if(!empty($addr['phone'])): ?>
                        <div class="text-muted">Phone: <?php echo e($addr['phone']); ?></div>
                    <?php endif; ?>
                    <div class="text-muted"><?php echo e($order->formatted_shipping_address); ?></div>
                    <?php if(filled($order->notes)): ?>
                        <div class="mt-2 p-2 bg-light rounded border">
                            <strong>Notes:</strong> <?php echo e($order->notes); ?>

                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card-store p-4 mb-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Status &amp; Payment</h6>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Order Status</span>
                    <span class="badge <?php echo e($order->status_badge_class); ?>"><?php echo e($order->status_label); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Payment Method</span>
                    <span class="fw-semibold text-uppercase"><?php echo e($order->payment_method); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Payment Status</span>
                    <span class="badge <?php echo e($order->payment_status_badge_class); ?>"><?php echo e(ucfirst((string) $order->payment_status)); ?></span>
                </div>
                <?php if($order->payment?->transaction_id): ?>
                    <div class="d-flex justify-content-between small">
                        <span class="text-muted">Transaction ID</span>
                        <span class="font-monospace"><?php echo e($order->payment->transaction_id); ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card-store p-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Amount Breakdown</h6>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Subtotal</span>
                    <span><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->subtotal, 2)); ?></span>
                </div>
                <?php if((float) $order->discount_amount > 0): ?>
                    <div class="d-flex justify-content-between mb-2 small text-success fw-semibold">
                        <span>Discount <?php echo e($order->coupon ? '(' . $order->coupon->code . ')' : ''); ?></span>
                        <span>-<?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->discount_amount, 2)); ?></span>
                    </div>
                <?php endif; ?>
                <div class="d-flex justify-content-between mb-3 small">
                    <span class="text-muted">Delivery Charge</span>
                    <span><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->delivery_charge, 2)); ?></span>
                </div>
                <div class="d-flex justify-content-between pt-3 border-top fw-bold">
                    <span>Grand Total</span>
                    <span class="text-success fs-5"><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->total_amount, 2)); ?></span>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/store/account/order_show.blade.php ENDPATH**/ ?>