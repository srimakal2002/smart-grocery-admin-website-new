<?php $__env->startSection('title', 'Order Management'); ?>
<?php $__env->startSection('page_title', 'Order Management'); ?>
<?php $__env->startSection('page_subtitle', 'Track customer orders, fulfillment statuses, payments, and invoices'); ?>

<?php $__env->startSection('content'); ?>
    <!-- Header & Quick Stats -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Customer Orders</h4>
            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                <span>Total: <strong class="text-dark"><?php echo e($stats['total']); ?></strong></span>
                <span>&middot;</span>
                <span class="text-warning-emphasis">Pending: <strong><?php echo e($stats['pending']); ?></strong></span>
                <span>&middot;</span>
                <span class="text-primary">In Progress: <strong><?php echo e($stats['active']); ?></strong></span>
                <span>&middot;</span>
                <span class="text-success">Delivered: <strong><?php echo e($stats['delivered']); ?></strong></span>
                <span>&middot;</span>
                <span class="text-danger">Cancelled: <strong><?php echo e($stats['cancelled']); ?></strong></span>
            </div>
        </div>
    </div>

    <!-- Search & Multi-Filter Bar -->
    <div class="card card-clean p-3 mb-4">
        <form method="GET" action="<?php echo e(route('admin.orders.index')); ?>" class="row g-2 align-items-end">
            <div class="col-12 col-lg-3">
                <label for="search" class="form-label small fw-semibold text-muted mb-1">Search</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="search"
                        id="search"
                        name="search"
                        value="<?php echo e($filters['search']); ?>"
                        class="form-control border-start-0"
                        placeholder="Order ID, #Number, or customer..."
                    >
                </div>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="date_from" class="form-label small fw-semibold text-muted mb-1">From Date</label>
                <input type="date" id="date_from" name="date_from" value="<?php echo e($filters['date_from']); ?>" class="form-control form-control-sm">
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="date_to" class="form-label small fw-semibold text-muted mb-1">To Date</label>
                <input type="date" id="date_to" name="date_to" value="<?php echo e($filters['date_to']); ?>" class="form-control form-control-sm">
            </div>

            <div class="col-6 col-md-3 col-lg-1">
                <label for="payment_method" class="form-label small fw-semibold text-muted mb-1">Method</label>
                <select id="payment_method" name="payment_method" class="form-select form-select-sm">
                    <option value="all" <?php echo e($filters['payment_method'] === 'all' ? 'selected' : ''); ?>>All</option>
                    <option value="cod" <?php echo e($filters['payment_method'] === 'cod' ? 'selected' : ''); ?>>COD</option>
                    <option value="razorpay" <?php echo e($filters['payment_method'] === 'razorpay' ? 'selected' : ''); ?>>Razorpay</option>
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="payment_status" class="form-label small fw-semibold text-muted mb-1">Payment Status</label>
                <select id="payment_status" name="payment_status" class="form-select form-select-sm">
                    <option value="all" <?php echo e($filters['payment_status'] === 'all' ? 'selected' : ''); ?>>All Payments</option>
                    <option value="pending" <?php echo e($filters['payment_status'] === 'pending' ? 'selected' : ''); ?>>Pending</option>
                    <option value="paid" <?php echo e($filters['payment_status'] === 'paid' ? 'selected' : ''); ?>>Paid</option>
                    <option value="failed" <?php echo e($filters['payment_status'] === 'failed' ? 'selected' : ''); ?>>Failed</option>
                    <option value="refunded" <?php echo e($filters['payment_status'] === 'refunded' ? 'selected' : ''); ?>>Refunded</option>
                </select>
            </div>

            <div class="col-12 col-md-4 col-lg-2">
                <label for="order_status" class="form-label small fw-semibold text-muted mb-1">Order Status</label>
                <select id="order_status" name="order_status" class="form-select form-select-sm">
                    <option value="all" <?php echo e($filters['order_status'] === 'all' ? 'selected' : ''); ?>>All Statuses</option>
                    <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $statusOption): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($statusOption); ?>" <?php echo e($filters['order_status'] === $statusOption ? 'selected' : ''); ?>>
                            <?php echo e(ucwords(str_replace('_', ' ', $statusOption))); ?>

                        </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>

            <div class="col-12 d-flex gap-2 mt-2">
                <button type="submit" class="btn btn-emerald btn-sm px-3">
                    <i class="bi bi-funnel me-1"></i> Apply Filters
                </button>
                <?php if(
                    $filters['search'] !== '' ||
                    $filters['date_from'] !== '' ||
                    $filters['date_to'] !== '' ||
                    $filters['payment_method'] !== 'all' ||
                    $filters['payment_status'] !== 'all' ||
                    $filters['order_status'] !== 'all'
                ): ?>
                    <a href="<?php echo e(route('admin.orders.index')); ?>" class="btn btn-light border btn-sm">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Orders Table -->
    <div class="card card-clean overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover table-clean mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Order ID</th>
                        <th>Customer</th>
                        <th>Order Date</th>
                        <th>Items</th>
                        <th>Grand Total</th>
                        <th>Payment</th>
                        <th>Order Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="ps-4">
                                <a href="<?php echo e(route('admin.orders.show', $order)); ?>" class="fw-bold text-success text-decoration-none">
                                    #<?php echo e($order->order_number); ?>

                                </a>
                                <div class="small text-muted">ID: <?php echo e($order->id); ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?php echo e($order->user?->name ?? 'Guest Customer'); ?></div>
                                <small class="text-muted"><?php echo e($order->user?->email); ?></small>
                            </td>
                            <td class="text-muted small">
                                <?php echo e(optional($order->ordered_at)->format('d M Y, h:i A')); ?>

                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    <?php echo e($order->items_count); ?> <?php echo e(Str::plural('item', $order->items_count)); ?>

                                </span>
                            </td>
                            <td class="fw-bold">
                                <?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->total_amount, 2)); ?>

                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1 align-items-start">
                                    <span class="badge bg-light text-dark border text-uppercase"><?php echo e($order->payment_method); ?></span>
                                    <span class="badge <?php echo e($order->payment_status_badge_class); ?>"><?php echo e(ucfirst((string) $order->payment_status)); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?php echo e($order->status_badge_class); ?>">
                                    <?php echo e($order->status_label); ?>

                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?php echo e(route('admin.orders.show', $order)); ?>"
                                       class="btn btn-sm btn-outline-success"
                                       title="View Order Details">
                                        <i class="bi bi-eye me-1"></i>Details
                                    </a>
                                    <a href="<?php echo e(route('admin.orders.invoice', $order)); ?>"
                                       class="btn btn-sm btn-light border"
                                       title="View & Print Invoice">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-cart-x fs-2 d-block mb-2 text-success opacity-50"></i>
                                <div class="fw-semibold text-dark mb-1">No orders found</div>
                                <p class="small mb-0">Try adjusting your search or filter criteria.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($orders->hasPages()): ?>
            <div class="px-4 py-3 border-top bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Showing <?php echo e($orders->firstItem()); ?> to <?php echo e($orders->lastItem()); ?> of <?php echo e($orders->total()); ?> orders
                </div>
                <div>
                    <?php echo e($orders->links()); ?>

                </div>
            </div>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/admin/orders/index.blade.php ENDPATH**/ ?>