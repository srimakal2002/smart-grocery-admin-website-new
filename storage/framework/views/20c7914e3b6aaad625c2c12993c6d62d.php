

<?php $__env->startSection('title', 'Payment Management'); ?>
<?php $__env->startSection('page_title', 'Payment Management'); ?>
<?php $__env->startSection('page_subtitle', 'Track Razorpay transactions, Cash on Delivery collections, and refunds'); ?>

<?php $__env->startSection('content'); ?>
    <!-- Header & Summary Metrics -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Payment Transactions</h4>
            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                <span>Total: <strong class="text-dark"><?php echo e($stats['totalCount']); ?></strong></span>
                <span>&middot;</span>
                <span class="text-success">Collected: <strong><?php echo e($currencySymbol); ?><?php echo e(number_format($stats['paidAmount'], 2)); ?></strong></span>
                <span>&middot;</span>
                <span class="text-warning-emphasis">Pending/Processing: <strong><?php echo e($stats['pendingCount']); ?></strong></span>
                <span>&middot;</span>
                <span class="text-danger">Failed: <strong><?php echo e($stats['failedCount']); ?></strong></span>
                <span>&middot;</span>
                <span class="text-info-emphasis">Refunded: <strong><?php echo e($stats['refundedCount']); ?></strong></span>
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="<?php echo e(route('admin.payments.index', ['refund_eligible' => 1])); ?>"
               class="btn btn-sm <?php echo e($filters['refund_eligible'] ? 'btn-emerald' : 'btn-outline-success'); ?>">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Refund Eligible
            </a>
            <a href="<?php echo e(route('admin.payments.index', ['payment_method' => 'cod', 'status' => 'pending'])); ?>"
               class="btn btn-sm btn-light border">
                <i class="bi bi-cash-coin me-1"></i> Pending COD
            </a>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="card card-clean p-3 mb-4">
        <form method="GET" action="<?php echo e(route('admin.payments.index')); ?>" class="row g-2 align-items-end">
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
                        placeholder="Transaction ID or Order #..."
                    >
                </div>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="payment_method" class="form-label small fw-semibold text-muted mb-1">Method</label>
                <select id="payment_method" name="payment_method" class="form-select form-select-sm">
                    <option value="all" <?php echo e($filters['payment_method'] === 'all' ? 'selected' : ''); ?>>All Methods</option>
                    <option value="razorpay" <?php echo e($filters['payment_method'] === 'razorpay' ? 'selected' : ''); ?>>Razorpay</option>
                    <option value="cod" <?php echo e($filters['payment_method'] === 'cod' ? 'selected' : ''); ?>>Cash on Delivery</option>
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="status" class="form-label small fw-semibold text-muted mb-1">Status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="all" <?php echo e($filters['status'] === 'all' ? 'selected' : ''); ?>>All Statuses</option>
                    <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $statusOption): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($statusOption); ?>" <?php echo e($filters['status'] === $statusOption ? 'selected' : ''); ?>>
                            <?php echo e(ucfirst($statusOption)); ?>

                        </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="date_from" class="form-label small fw-semibold text-muted mb-1">From Date</label>
                <input type="date" id="date_from" name="date_from" value="<?php echo e($filters['date_from']); ?>" class="form-control form-control-sm">
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="date_to" class="form-label small fw-semibold text-muted mb-1">To Date</label>
                <input type="date" id="date_to" name="date_to" value="<?php echo e($filters['date_to']); ?>" class="form-control form-control-sm">
            </div>

            <div class="col-12 col-lg-auto d-flex gap-2">
                <button type="submit" class="btn btn-emerald btn-sm px-3">Filter</button>
                <?php if(
                    $filters['search'] !== '' ||
                    $filters['payment_method'] !== 'all' ||
                    $filters['status'] !== 'all' ||
                    $filters['date_from'] !== '' ||
                    $filters['date_to'] !== '' ||
                    $filters['refund_eligible']
                ): ?>
                    <a href="<?php echo e(route('admin.payments.index')); ?>" class="btn btn-light border btn-sm">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Payments Table -->
    <div class="card card-clean overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover table-clean mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Payment ID</th>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Transaction ID</th>
                        <th>Method</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Payment Date</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $payment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="ps-4 fw-semibold text-muted">#<?php echo e($payment->id); ?></td>
                            <td>
                                <?php if($payment->order): ?>
                                    <a href="<?php echo e(route('admin.orders.show', $payment->order)); ?>" class="fw-bold text-success text-decoration-none">
                                        #<?php echo e($payment->order->order_number); ?>

                                    </a>
                                    <div class="small text-muted">Order ID: <?php echo e($payment->order->id); ?></div>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?php echo e($payment->user?->name ?? 'Guest'); ?></div>
                                <small class="text-muted"><?php echo e($payment->user?->email); ?></small>
                            </td>
                            <td>
                                <?php if($payment->transaction_id): ?>
                                    <code class="small bg-light px-2 py-1 rounded border"><?php echo e($payment->transaction_id); ?></code>
                                <?php else: ?>
                                    <span class="text-muted small">Pending</span>
                                <?php endif; ?>
                                <?php if($payment->refund_transaction_id): ?>
                                    <div class="small text-info-emphasis mt-1">
                                        Refund: <code><?php echo e($payment->refund_transaction_id); ?></code>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border text-uppercase">
                                    <?php echo e($payment->payment_method); ?>

                                </span>
                            </td>
                            <td class="fw-bold">
                                <?php echo e($currencySymbol); ?><?php echo e(number_format((float) $payment->amount, 2)); ?>

                            </td>
                            <td>
                                <span class="badge <?php echo e($payment->status_badge_class); ?>">
                                    <?php echo e(ucfirst((string) $payment->status)); ?>

                                </span>
                            </td>
                            <td class="text-muted small">
                                <?php echo e(optional($payment->paid_at ?? $payment->created_at)->format('d M Y, h:i A')); ?>

                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?php echo e(route('admin.payments.show', $payment)); ?>"
                                       class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-eye me-1"></i>Details
                                    </a>

                                    <?php if($payment->canCollectCod()): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-emerald"
                                                title="Mark COD Collected"
                                                data-confirm-form="#collect-cod-<?php echo e($payment->id); ?>"
                                                data-confirm-message="Confirm Cash on Delivery collection of <?php echo e($currencySymbol); ?><?php echo e(number_format((float) $payment->amount, 2)); ?> for Order #<?php echo e($payment->order?->order_number); ?>?"
                                                data-confirm-btn-class="btn btn-emerald"
                                                data-confirm-btn-text="Mark Collected">
                                            <i class="bi bi-cash-coin"></i>
                                        </button>

                                        <form id="collect-cod-<?php echo e($payment->id); ?>"
                                              method="POST"
                                              action="<?php echo e(route('admin.payments.collect-cod', $payment)); ?>"
                                              class="d-none">
                                            <?php echo csrf_field(); ?>
                                            <?php echo method_field('PATCH'); ?>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-credit-card fs-2 d-block mb-2 text-success opacity-50"></i>
                                <div class="fw-semibold text-dark mb-1">No payment transactions found</div>
                                <p class="small mb-0">Adjust your filters or wait for customer transactions.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($payments->hasPages()): ?>
            <div class="px-4 py-3 border-top bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Showing <?php echo e($payments->firstItem()); ?> to <?php echo e($payments->lastItem()); ?> of <?php echo e($payments->total()); ?> payments
                </div>
                <div>
                    <?php echo e($payments->links()); ?>

                </div>
            </div>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/admin/payments/index.blade.php ENDPATH**/ ?>