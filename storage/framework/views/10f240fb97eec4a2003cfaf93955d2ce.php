<?php
    $admin = Auth::guard('admin')->user();
?>

<header class="admin-topbar px-3 px-lg-4 d-flex align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
        <button type="button" id="sidebarToggleBtn" class="btn btn-light border d-lg-none" aria-label="Toggle navigation">
            <i class="bi bi-list fs-5"></i>
        </button>

        <div class="d-none d-md-block">
            <h6 class="mb-0 fw-bold text-dark"><?php echo $__env->yieldContent('page_title', 'Dashboard'); ?></h6>
            <small class="text-muted"><?php echo $__env->yieldContent('page_subtitle', 'Smart Grocery Store Overview'); ?></small>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 gap-md-3">
        <?php if(isset($metrics)): ?>
            <div class="dropdown">
                <button class="btn btn-light border position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-bell"></i>
                    <?php if(($metrics['pendingOrders'] ?? 0) + ($metrics['lowStockProducts'] ?? 0) > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-success">
                            <?php echo e(($metrics['pendingOrders'] ?? 0) + ($metrics['lowStockProducts'] ?? 0)); ?>

                        </span>
                    <?php endif; ?>
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="width: 280px;">
                    <div class="px-2 py-1 fw-bold small text-muted text-uppercase">Store Alerts</div>
                    <div class="dropdown-divider my-1"></div>
                    <div class="px-2 py-2 small d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-clock-history text-warning me-2"></i>Pending Orders</span>
                        <span class="badge bg-warning-subtle text-warning-emphasis"><?php echo e($metrics['pendingOrders'] ?? 0); ?></span>
                    </div>
                    <div class="px-2 py-2 small d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-exclamation-triangle text-danger me-2"></i>Low Stock Items</span>
                        <span class="badge bg-danger-subtle text-danger"><?php echo e($metrics['lowStockProducts'] ?? 0); ?></span>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="dropdown">
            <button class="btn btn-light border d-flex align-items-center gap-2 dropdown-toggle"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false">
                <span class="rounded-circle bg-success-subtle text-success fw-bold d-inline-flex align-items-center justify-content-center"
                      style="width: 28px; height: 28px; font-size: 0.8rem;">
                    <?php echo e(strtoupper(substr($admin?->name ?? 'A', 0, 1))); ?>

                </span>
                <span class="d-none d-sm-inline small fw-semibold"><?php echo e($admin?->name); ?></span>
            </button>

            <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                <li class="px-3 py-2">
                    <div class="fw-semibold small"><?php echo e($admin?->name); ?></div>
                    <div class="text-muted small"><?php echo e($admin?->email); ?></div>
                    <span class="badge bg-success-subtle text-success mt-1"><?php echo e($admin?->role_label); ?></span>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="<?php echo e(route('admin.logout')); ?>">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="dropdown-item text-danger d-flex align-items-center gap-2">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>Sign Out</span>
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
<?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/admin/partials/header.blade.php ENDPATH**/ ?>