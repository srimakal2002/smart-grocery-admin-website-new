<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <?php if (isset($component)) { $__componentOriginal5145e38ee2dc9247b63d3331ecbe8f11 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5145e38ee2dc9247b63d3331ecbe8f11 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.store.seo-meta','data' => ['siteSettings' => $siteSettings ?? [],'pageTitle' => $__env->yieldContent('title')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('store.seo-meta'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['site-settings' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($siteSettings ?? []),'page-title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($__env->yieldContent('title'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5145e38ee2dc9247b63d3331ecbe8f11)): ?>
<?php $attributes = $__attributesOriginal5145e38ee2dc9247b63d3331ecbe8f11; ?>
<?php unset($__attributesOriginal5145e38ee2dc9247b63d3331ecbe8f11); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5145e38ee2dc9247b63d3331ecbe8f11)): ?>
<?php $component = $__componentOriginal5145e38ee2dc9247b63d3331ecbe8f11; ?>
<?php unset($__componentOriginal5145e38ee2dc9247b63d3331ecbe8f11); ?>
<?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?php echo e(asset('assets/store/css/store.css')); ?>" rel="stylesheet">
    <?php echo $__env->yieldPushContent('styles'); ?>
</head>
<body class="fm-body d-flex flex-column min-vh-100">
    <?php
        $siteName = $siteSettings['site_name'] ?? 'FreshMart Smart Grocery';
        $siteLogoUrl = $siteSettings['site_logo_url'] ?? null;
        $siteTagline = $siteSettings['site_tagline'] ?? '';
        $storeAddressParts = array_filter([
            $siteSettings['store_address'] ?? ($siteSettings['address'] ?? ''),
            $siteSettings['store_city'] ?? '',
            $siteSettings['store_state'] ?? '',
            $siteSettings['store_pincode'] ?? '',
            $siteSettings['store_country'] ?? '',
        ]);
        $cartTotalQty = array_sum(app(\App\Services\CartService::class)->getCartQuantities(Auth::guard('web')->user()));
    ?>

    <header class="fm-header">
        <div class="container">
            <div class="fm-header-inner">
                <a class="fm-brand d-flex align-items-center gap-2" href="<?php echo e(route('home')); ?>">
                    <?php if($siteLogoUrl): ?>
                        <img src="<?php echo e($siteLogoUrl); ?>" alt="<?php echo e($siteName); ?>" referrerpolicy="no-referrer" style="height: 32px; max-width: 140px; object-fit: contain;">
                    <?php else: ?>
                        <span><?php echo e($siteName); ?></span>
                    <?php endif; ?>
                </a>

                <nav class="fm-nav d-none d-lg-flex" aria-label="Primary Storefront Navigation">
                    <a href="<?php echo e(route('home')); ?>" class="fm-nav-link <?php echo e(request()->routeIs('home') ? 'active' : ''); ?>">Home</a>
                    <a href="<?php echo e(route('store.catalog.index')); ?>" class="fm-nav-link <?php echo e(request()->routeIs('store.catalog.*') ? 'active' : ''); ?>">Shop</a>
                    <?php if(auth()->guard('web')->check()): ?>
                        <a href="<?php echo e(route('store.account.orders')); ?>" class="fm-nav-link <?php echo e(request()->routeIs('store.account.orders*') ? 'active' : ''); ?>">My Orders</a>
                        <a href="<?php echo e(route('store.account.profile')); ?>" class="fm-nav-link <?php echo e(request()->routeIs('store.account.profile*') ? 'active' : ''); ?>">Account</a>
                    <?php else: ?>
                        <a href="<?php echo e(route('store.login')); ?>" class="fm-nav-link <?php echo e(request()->routeIs('store.login*') ? 'active' : ''); ?>">Login</a>
                        <a href="<?php echo e(route('store.register')); ?>" class="fm-nav-link <?php echo e(request()->routeIs('store.register*') ? 'active' : ''); ?>">Register</a>
                    <?php endif; ?>
                    <a href="<?php echo e(route('admin.login')); ?>" class="fm-nav-link">Admin</a>
                </nav>

                <div class="d-flex align-items-center gap-2 shrink-0">
                    <?php if(auth()->guard('web')->check()): ?>
                        <form method="POST" action="<?php echo e(route('store.logout')); ?>" class="d-none d-lg-inline">
                            <?php echo csrf_field(); ?>
                            <button type="submit" class="btn btn-link btn-sm text-decoration-none text-muted px-2">Logout</button>
                        </form>
                    <?php endif; ?>

                    <a href="<?php echo e(route('store.cart.index')); ?>" class="btn btn-emerald btn-sm px-3 py-2 fm-tabular">
                        <i class="bi bi-cart3 me-1"></i> Cart (<?php echo e($cartTotalQty); ?>)
                    </a>

                    <button class="btn btn-light border btn-sm d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#mobileStoreNav" aria-label="Toggle Menu">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                </div>
            </div>

            <div class="collapse border-top py-3 d-lg-none" id="mobileStoreNav">
                <div class="d-flex flex-column gap-2">
                    <a href="<?php echo e(route('home')); ?>" class="fm-nav-link">Home</a>
                    <a href="<?php echo e(route('store.catalog.index')); ?>" class="fm-nav-link">Shop Groceries</a>
                    <?php if(auth()->guard('web')->check()): ?>
                        <a href="<?php echo e(route('store.account.orders')); ?>" class="fm-nav-link">My Orders</a>
                        <a href="<?php echo e(route('store.account.profile')); ?>" class="fm-nav-link">Account (<?php echo e(Auth::guard('web')->user()->name); ?>)</a>
                        <form method="POST" action="<?php echo e(route('store.logout')); ?>" class="pt-1">
                            <?php echo csrf_field(); ?>
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Logout</button>
                        </form>
                    <?php else: ?>
                        <a href="<?php echo e(route('store.login')); ?>" class="fm-nav-link">Login</a>
                        <a href="<?php echo e(route('store.register')); ?>" class="fm-nav-link">Register</a>
                    <?php endif; ?>
                    <a href="<?php echo e(route('admin.login')); ?>" class="fm-nav-link">Admin Console</a>
                </div>
            </div>
        </div>
    </header>

    <main class="container py-4 py-lg-5 flex-grow-1">
        <?php if(session('success')): ?>
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                <div><?php echo e(session('success')); ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if(session('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                <i class="bi bi-exclamation-octagon-fill"></i>
                <div><?php echo e(session('error')); ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if(!empty($couponNotice)): ?>
            <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                <i class="bi bi-info-circle-fill"></i>
                <div><?php echo e($couponNotice); ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php echo $__env->yieldContent('content'); ?>
    </main>

    <footer class="fm-footer pt-5 pb-4 mt-auto">
        <div class="container">
            <div class="row g-4 mb-4">
                <div class="col-12 col-md-4">
                    <div class="fw-bold text-dark fs-6 mb-1"><?php echo e($siteName); ?></div>
                    <?php if(filled($siteTagline)): ?>
                        <div class="text-success fw-medium small mb-2"><?php echo e($siteTagline); ?></div>
                    <?php endif; ?>
                    <?php if(!empty($siteSettings['site_description'])): ?>
                        <p class="mb-2"><?php echo e($siteSettings['site_description']); ?></p>
                    <?php endif; ?>
                    <?php if(!empty($siteSettings['estimated_delivery_time']) && filter_var($siteSettings['delivery_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN)): ?>
                        <div class="small text-dark fw-medium">
                            Estimated Delivery: <?php echo e($siteSettings['estimated_delivery_time']); ?>

                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-12 col-md-4">
                    <div class="fw-bold text-dark mb-2">Contact &amp; Store</div>
                    <?php if(!empty($siteSettings['contact_email'])): ?>
                        <div class="mb-1"><?php echo e($siteSettings['contact_email']); ?></div>
                    <?php endif; ?>
                    <?php if(!empty($siteSettings['phone_number'])): ?>
                        <div class="mb-1 fm-tabular"><?php echo e($siteSettings['phone_number']); ?></div>
                    <?php endif; ?>
                    <?php if(!empty($siteSettings['whatsapp_number'])): ?>
                        <div class="mb-1 fm-tabular">WhatsApp: <?php echo e($siteSettings['whatsapp_number']); ?></div>
                    <?php endif; ?>
                    <?php if(!empty($storeAddressParts)): ?>
                        <div class="mt-2"><?php echo e(implode(', ', $storeAddressParts)); ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-12 col-md-4 text-md-end">
                    <div class="fw-bold text-dark mb-2">Connect With Us</div>
                    <div class="d-inline-flex gap-2">
                        <?php if(!empty($siteSettings['facebook_url'])): ?>
                            <a href="<?php echo e($siteSettings['facebook_url']); ?>" target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-light border" aria-label="Facebook">
                                <i class="bi bi-facebook text-primary"></i>
                            </a>
                        <?php endif; ?>
                        <?php if(!empty($siteSettings['instagram_url'])): ?>
                            <a href="<?php echo e($siteSettings['instagram_url']); ?>" target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-light border" aria-label="Instagram">
                                <i class="bi bi-instagram text-danger"></i>
                            </a>
                        <?php endif; ?>
                        <?php if(!empty($siteSettings['youtube_url'])): ?>
                            <a href="<?php echo e($siteSettings['youtube_url']); ?>" target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-light border" aria-label="YouTube">
                                <i class="bi bi-youtube text-danger"></i>
                            </a>
                        <?php endif; ?>
                        <?php if(!empty($siteSettings['whatsapp_url'])): ?>
                            <a href="<?php echo e($siteSettings['whatsapp_url']); ?>" target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-light border" aria-label="WhatsApp">
                                <i class="bi bi-whatsapp text-success"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="border-top pt-3 text-center">
                &copy; <?php echo e(date('Y')); ?> <?php echo e(!empty($siteSettings['copyright_text']) ? $siteSettings['copyright_text'] : $siteName); ?>

            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/store/layouts/app.blade.php ENDPATH**/ ?>