<?php $__env->startSection('title', 'My Orders'); ?>

<?php $__env->startSection('content'); ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-1">My Orders</h3>
            <p class="text-muted small mb-0">Track the delivery status and payment history of all your grocery orders.</p>
        </div>
        <a href="<?php echo e(route('store.catalog.index')); ?>" class="btn btn-emerald btn-sm fw-semibold">
            <i class="bi bi-basket2 me-1"></i> Continue Shopping
        </a>
    </div>

    <div class="card-store p-3 mb-4">
        <form method="GET" action="<?php echo e(route('store.account.orders')); ?>" class="d-flex flex-wrap align-items-center gap-2">
            <label for="orderStatusFilter" class="small fw-semibold text-muted me-1">Filter by Status:</label>
            <select id="orderStatusFilter" name="status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                <option value="all" <?php echo e($activeStatus === 'all' ? 'selected' : ''); ?>>All Orders</option>
                <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($status); ?>" <?php echo e($activeStatus === $status ? 'selected' : ''); ?>>
                        <?php echo e(ucwords(str_replace('_', ' ', $status))); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </form>
    </div>

    <?php if($orders->isEmpty()): ?>
        <div class="card-store p-5 text-center">
            <i class="bi bi-bag-x display-5 text-success opacity-50 d-block mb-3"></i>
            <h5 class="fw-bold mb-1">No orders found</h5>
            <p class="text-muted small mb-3">Once you complete checkout, your orders will appear here.</p>
            <div>
                <a href="<?php echo e(route('store.catalog.index')); ?>" class="btn btn-emerald btn-sm">Browse Groceries</a>
            </div>
        </div>
    <?php else: ?>
        <div class="card-store overflow-hidden">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="bg-light small text-uppercase text-muted">
                        <tr>
                            <th class="ps-4">Order #</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Payment</th>
                            <th>Order Status</th>
                            <th class="text-end">Total</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="ps-4 fw-semibold">#<?php echo e($order->order_number); ?></td>
                                <td class="small text-muted"><?php echo e($order->ordered_at?->format('d M Y, h:i A')); ?></td>
                                <td class="small"><?php echo e($order->items_count); ?> <?php echo e(Str::plural('item', $order->items_count)); ?></td>
                                <td class="small">
                                    <span class="text-uppercase fw-semibold"><?php echo e($order->payment_method); ?></span>
                                    <span class="badge <?php echo e($order->payment_status_badge_class); ?> ms-1"><?php echo e(ucfirst((string) $order->payment_status)); ?></span>
                                </td>
                                <td>
                                    <span class="badge <?php echo e($order->status_badge_class); ?>"><?php echo e($order->status_label); ?></span>
                                </td>
                                <td class="text-end fw-bold text-success"><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->total_amount, 2)); ?></td>
                                <td class="text-end pe-4">
                                    <a href="<?php echo e(route('store.account.orders.show', $order)); ?>" class="btn btn-sm btn-outline-success">
                                        Details
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4 d-flex justify-content-center">
            <?php echo e($orders->links()); ?>

        </div>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/store/account/orders.blade.php ENDPATH**/ ?>