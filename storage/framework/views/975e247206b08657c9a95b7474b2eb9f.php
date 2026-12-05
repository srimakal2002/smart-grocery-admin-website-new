<?php $__env->startSection('title', 'Customer Management'); ?>
<?php $__env->startSection('page_title', 'Customer Management'); ?>
<?php $__env->startSection('page_subtitle', 'View registered shoppers, addresses, order history, and account status'); ?>

<?php $__env->startSection('content'); ?>
    <!-- Header & Quick Stats -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Registered Customers</h4>
            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                <span>Total: <strong class="text-dark"><?php echo e($stats['total']); ?></strong></span>
                <span>&middot;</span>
                <span class="text-success">Active: <strong><?php echo e($stats['active']); ?></strong></span>
                <span>&middot;</span>
                <span>Inactive: <strong class="text-dark"><?php echo e($stats['inactive']); ?></strong></span>
            </div>
        </div>
    </div>

    <!-- Search, Filter & Sort -->
    <div class="card card-clean p-3 mb-4">
        <form method="GET" action="<?php echo e(route('admin.customers.index')); ?>" class="row g-2 align-items-center">
            <div class="col-12 col-md-5 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="search"
                        name="search"
                        value="<?php echo e($filters['search']); ?>"
                        class="form-control border-start-0"
                        placeholder="Search by name, email, or phone number..."
                    >
                </div>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <select name="status" class="form-select" aria-label="Filter by account status">
                    <option value="all" <?php echo e($filters['status'] === 'all' ? 'selected' : ''); ?>>All Accounts</option>
                    <option value="active" <?php echo e($filters['status'] === 'active' ? 'selected' : ''); ?>>Active</option>
                    <option value="inactive" <?php echo e($filters['status'] === 'inactive' ? 'selected' : ''); ?>>Inactive</option>
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-3">
                <select name="sort" class="form-select" aria-label="Sort by registration date">
                    <option value="latest" <?php echo e($filters['sort'] === 'latest' ? 'selected' : ''); ?>>Registered: Newest First</option>
                    <option value="oldest" <?php echo e($filters['sort'] === 'oldest' ? 'selected' : ''); ?>>Registered: Oldest First</option>
                </select>
            </div>

            <div class="col-12 col-lg-auto d-flex gap-2">
                <button type="submit" class="btn btn-emerald px-3">Filter</button>
                <?php if($filters['search'] !== '' || $filters['status'] !== 'all' || $filters['sort'] !== 'latest'): ?>
                    <a href="<?php echo e(route('admin.customers.index')); ?>" class="btn btn-light border">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Customers Table -->
    <div class="card card-clean overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover table-clean mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">ID</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Orders</th>
                        <th>Total Spent</th>
                        <th>Registered</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="ps-4 fw-semibold text-muted">#<?php echo e($customer->id); ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="rounded-circle bg-success-subtle text-success fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                          style="width: 36px; height: 36px;">
                                        <?php echo e(strtoupper(substr($customer->name, 0, 1))); ?>

                                    </span>
                                    <div>
                                        <a href="<?php echo e(route('admin.customers.show', $customer)); ?>" class="fw-semibold text-dark text-decoration-none">
                                            <?php echo e($customer->name); ?>

                                        </a>
                                        <div class="small text-muted"><?php echo e($customer->email); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-muted"><?php echo e($customer->phone ?: '—'); ?></td>
                            <td>
                                <a href="<?php echo e(route('admin.customers.orders', $customer)); ?>" class="badge bg-light text-dark border text-decoration-none">
                                    <?php echo e($customer->orders_count); ?> <?php echo e(Str::plural('order', $customer->orders_count)); ?>

                                </a>
                            </td>
                            <td class="fw-semibold">
                                <?php echo e($currencySymbol); ?><?php echo e(number_format((float) ($customer->total_spent ?? 0), 2)); ?>

                            </td>
                            <td class="text-muted small">
                                <?php echo e(optional($customer->created_at)->format('d M Y')); ?>

                            </td>
                            <td>
                                <?php if($customer->is_active): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-check-circle me-1"></i>Active
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                        <i class="bi bi-slash-circle me-1"></i>Inactive
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?php echo e(route('admin.customers.show', $customer)); ?>"
                                       class="btn btn-sm btn-light border"
                                       title="Customer Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?php echo e(route('admin.customers.orders', $customer)); ?>"
                                       class="btn btn-sm btn-light border"
                                       title="Order History">
                                        <i class="bi bi-receipt"></i>
                                    </a>
                                    <a href="<?php echo e(route('admin.customers.edit', $customer)); ?>"
                                       class="btn btn-sm btn-outline-success"
                                       title="Edit Customer">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <button type="button"
                                            class="btn btn-sm <?php echo e($customer->is_active ? 'btn-outline-danger' : 'btn-outline-success'); ?>"
                                            title="<?php echo e($customer->is_active ? 'Deactivate Account' : 'Activate Account'); ?>"
                                            data-confirm-form="#toggle-customer-<?php echo e($customer->id); ?>"
                                            data-confirm-message="<?php echo e($customer->is_active ? 'Deactivate' : 'Activate'); ?> customer account for &quot;<?php echo e($customer->name); ?>&quot;?<?php echo e($customer->is_active ? ' Active sessions for this customer will be signed out.' : ''); ?>"
                                            data-confirm-btn-class="btn <?php echo e($customer->is_active ? 'btn-danger' : 'btn-emerald'); ?>"
                                            data-confirm-btn-text="<?php echo e($customer->is_active ? 'Deactivate' : 'Activate'); ?>">
                                        <i class="bi <?php echo e($customer->is_active ? 'bi-person-slash' : 'bi-person-check'); ?>"></i>
                                    </button>

                                    <form id="toggle-customer-<?php echo e($customer->id); ?>"
                                          method="POST"
                                          action="<?php echo e(route('admin.customers.toggle-status', $customer)); ?>"
                                          class="d-none">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('PATCH'); ?>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-people fs-2 d-block mb-2 text-success opacity-50"></i>
                                <div class="fw-semibold text-dark mb-1">No customers found</div>
                                <p class="small mb-0">Try adjusting your search query or account status filter.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($customers->hasPages()): ?>
            <div class="px-4 py-3 border-top bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Showing <?php echo e($customers->firstItem()); ?> to <?php echo e($customers->lastItem()); ?> of <?php echo e($customers->total()); ?> customers
                </div>
                <div>
                    <?php echo e($customers->links()); ?>

                </div>
            </div>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/admin/customers/index.blade.php ENDPATH**/ ?>