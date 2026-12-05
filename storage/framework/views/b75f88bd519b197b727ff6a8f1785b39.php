<?php
    $admin = Auth::guard('admin')->user();
?>

<aside id="adminSidebar" class="admin-sidebar">
    <div class="px-3 py-3 border-bottom d-flex align-items-center gap-2">
        <span class="brand-badge" style="width: 40px; height: 40px; font-size: 1.15rem;">
            <i class="bi bi-basket2-fill"></i>
        </span>
        <div>
            <div class="fw-bold lh-sm text-dark">FreshMart</div>
            <small class="text-success fw-semibold">Admin Console</small>
        </div>
    </div>

    <div class="flex-grow-1 overflow-y-auto py-2">
        <div class="nav-section-label">Overview</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo e(request()->routeIs('admin.dashboard') ? 'active' : ''); ?>"
                   href="<?php echo e(route('admin.dashboard')); ?>">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>Dashboard</span>
                </a>
            </li>
        </ul>

        <div class="nav-section-label mt-2">Catalog &amp; Store</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo e(Route::has('admin.categories.index') ? (request()->routeIs('admin.categories.*') ? 'active' : '') : 'disabled-module'); ?>"
                   href="<?php echo e(Route::has('admin.categories.index') ? route('admin.categories.index') : '#'); ?>"
                   <?php if (! (Route::has('admin.categories.index'))): ?> title="Next module" <?php endif; ?>>
                    <i class="bi bi-tags"></i>
                    <span class="flex-grow-1">Categories</span>
                    <?php if (! (Route::has('admin.categories.index'))): ?>
                        <span class="badge bg-light text-muted border">Soon</span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo e(Route::has('admin.products.index') ? (request()->routeIs('admin.products.*') ? 'active' : '') : 'disabled-module'); ?>"
                   href="<?php echo e(Route::has('admin.products.index') ? route('admin.products.index') : '#'); ?>">
                    <i class="bi bi-box-seam"></i>
                    <span class="flex-grow-1">Products</span>
                    <?php if (! (Route::has('admin.products.index'))): ?>
                        <span class="badge bg-light text-muted border">Soon</span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>

        <div class="nav-section-label mt-2">Sales &amp; Users</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo e(Route::has('admin.orders.index') ? (request()->routeIs('admin.orders.*') ? 'active' : '') : 'disabled-module'); ?>"
                   href="<?php echo e(Route::has('admin.orders.index') ? route('admin.orders.index') : '#'); ?>">
                    <i class="bi bi-cart-check"></i>
                    <span class="flex-grow-1">Orders</span>
                    <?php if (! (Route::has('admin.orders.index'))): ?>
                        <span class="badge bg-light text-muted border">Soon</span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo e(Route::has('admin.customers.index') ? (request()->routeIs('admin.customers.*') ? 'active' : '') : 'disabled-module'); ?>"
                   href="<?php echo e(Route::has('admin.customers.index') ? route('admin.customers.index') : '#'); ?>">
                    <i class="bi bi-people"></i>
                    <span class="flex-grow-1">Customers</span>
                    <?php if (! (Route::has('admin.customers.index'))): ?>
                        <span class="badge bg-light text-muted border">Soon</span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo e(Route::has('admin.payments.index') ? (request()->routeIs('admin.payments.*') ? 'active' : '') : 'disabled-module'); ?>"
                   href="<?php echo e(Route::has('admin.payments.index') ? route('admin.payments.index') : '#'); ?>">
                    <i class="bi bi-credit-card"></i>
                    <span class="flex-grow-1">Payments</span>
                    <?php if (! (Route::has('admin.payments.index'))): ?>
                        <span class="badge bg-light text-muted border">Soon</span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo e(Route::has('admin.coupons.index') ? (request()->routeIs('admin.coupons.*') ? 'active' : '') : 'disabled-module'); ?>"
                   href="<?php echo e(Route::has('admin.coupons.index') ? route('admin.coupons.index') : '#'); ?>">
                    <i class="bi bi-ticket-perforated"></i>
                    <span class="flex-grow-1">Coupons</span>
                    <?php if (! (Route::has('admin.coupons.index'))): ?>
                        <span class="badge bg-light text-muted border">Soon</span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>

        <?php if($admin && $admin->hasRole(['super_admin', 'manager'])): ?>
            <div class="nav-section-label mt-2">Administration</div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link <?php echo e(Route::has('admin.settings.index') ? (request()->routeIs('admin.settings.*') ? 'active' : '') : 'disabled-module'); ?>"
                       href="<?php echo e(Route::has('admin.settings.index') ? route('admin.settings.index') : '#'); ?>">
                        <i class="bi bi-gear"></i>
                        <span class="flex-grow-1">Settings</span>
                        <?php if (! (Route::has('admin.settings.index'))): ?>
                            <span class="badge bg-light text-muted border">Soon</span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>
        <?php endif; ?>
    </div>

    <div class="p-3 border-top bg-light">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold"
                 style="width: 36px; height: 36px;">
                <?php echo e(strtoupper(substr($admin?->name ?? 'A', 0, 1))); ?>

            </div>
            <div class="min-w-0 flex-grow-1">
                <div class="fw-semibold small text-truncate"><?php echo e($admin?->name); ?></div>
                <div class="text-muted" style="font-size: 0.75rem;"><?php echo e($admin?->role_label); ?></div>
            </div>
        </div>
    </div>
</aside>
<?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/admin/partials/sidebar.blade.php ENDPATH**/ ?>