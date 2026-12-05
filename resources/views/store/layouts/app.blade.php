<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-store.seo-meta :site-settings="$siteSettings ?? []" :page-title="$__env->yieldContent('title')" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/store/css/store.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="fm-body d-flex flex-column min-vh-100">
    @php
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
    @endphp

    <header class="fm-header">
        <div class="container">
            <div class="fm-header-inner">
                <a class="fm-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
                    @if ($siteLogoUrl)
                        <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" referrerpolicy="no-referrer" style="height: 32px; max-width: 140px; object-fit: contain;">
                    @else
                        <span>{{ $siteName }}</span>
                    @endif
                </a>

                <nav class="fm-nav d-none d-lg-flex" aria-label="Primary Storefront Navigation">
                    <a href="{{ route('home') }}" class="fm-nav-link {{ request()->routeIs('home') ? 'active' : '' }}">Home</a>
                    <a href="{{ route('store.catalog.index') }}" class="fm-nav-link {{ request()->routeIs('store.catalog.*') ? 'active' : '' }}">Shop</a>
                    @auth('web')
                        <a href="{{ route('store.account.orders') }}" class="fm-nav-link {{ request()->routeIs('store.account.orders*') ? 'active' : '' }}">My Orders</a>
                        <a href="{{ route('store.account.profile') }}" class="fm-nav-link {{ request()->routeIs('store.account.profile*') ? 'active' : '' }}">Account</a>
                    @else
                        <a href="{{ route('store.login') }}" class="fm-nav-link {{ request()->routeIs('store.login*') ? 'active' : '' }}">Login</a>
                        <a href="{{ route('store.register') }}" class="fm-nav-link {{ request()->routeIs('store.register*') ? 'active' : '' }}">Register</a>
                    @endauth
                    <a href="{{ route('admin.login') }}" class="fm-nav-link">Admin</a>
                </nav>

                <div class="d-flex align-items-center gap-2 shrink-0">
                    @auth('web')
                        <form method="POST" action="{{ route('store.logout') }}" class="d-none d-lg-inline">
                            @csrf
                            <button type="submit" class="btn btn-link btn-sm text-decoration-none text-muted px-2">Logout</button>
                        </form>
                    @endauth

                    <a href="{{ route('store.cart.index') }}" class="btn btn-emerald btn-sm px-3 py-2 fm-tabular">
                        <i class="bi bi-cart3 me-1"></i> Cart ({{ $cartTotalQty }})
                    </a>

                    <button class="btn btn-light border btn-sm d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#mobileStoreNav" aria-label="Toggle Menu">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                </div>
            </div>

            <div class="collapse border-top py-3 d-lg-none" id="mobileStoreNav">
                <div class="d-flex flex-column gap-2">
                    <a href="{{ route('home') }}" class="fm-nav-link">Home</a>
                    <a href="{{ route('store.catalog.index') }}" class="fm-nav-link">Shop Groceries</a>
                    @auth('web')
                        <a href="{{ route('store.account.orders') }}" class="fm-nav-link">My Orders</a>
                        <a href="{{ route('store.account.profile') }}" class="fm-nav-link">Account ({{ Auth::guard('web')->user()->name }})</a>
                        <form method="POST" action="{{ route('store.logout') }}" class="pt-1">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Logout</button>
                        </form>
                    @else
                        <a href="{{ route('store.login') }}" class="fm-nav-link">Login</a>
                        <a href="{{ route('store.register') }}" class="fm-nav-link">Register</a>
                    @endauth
                    <a href="{{ route('admin.login') }}" class="fm-nav-link">Admin Console</a>
                </div>
            </div>
        </div>
    </header>

    <main class="container py-4 py-lg-5 flex-grow-1">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                <i class="bi bi-exclamation-octagon-fill"></i>
                <div>{{ session('error') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (!empty($couponNotice))
            <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                <i class="bi bi-info-circle-fill"></i>
                <div>{{ $couponNotice }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="fm-footer pt-5 pb-4 mt-auto">
        <div class="container">
            <div class="row g-4 mb-4">
                <div class="col-12 col-md-4">
                    <div class="fw-bold text-dark fs-6 mb-1">{{ $siteName }}</div>
                    @if (filled($siteTagline))
                        <div class="text-success fw-medium small mb-2">{{ $siteTagline }}</div>
                    @endif
                    @if (!empty($siteSettings['site_description']))
                        <p class="mb-2">{{ $siteSettings['site_description'] }}</p>
                    @endif
                    @if (!empty($siteSettings['estimated_delivery_time']) && filter_var($siteSettings['delivery_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN))
                        <div class="small text-dark fw-medium">
                            Estimated Delivery: {{ $siteSettings['estimated_delivery_time'] }}
                        </div>
                    @endif
                </div>

                <div class="col-12 col-md-4">
                    <div class="fw-bold text-dark mb-2">Contact &amp; Store</div>
                    @if (!empty($siteSettings['contact_email']))
                        <div class="mb-1">{{ $siteSettings['contact_email'] }}</div>
                    @endif
                    @if (!empty($siteSettings['phone_number']))
                        <div class="mb-1 fm-tabular">{{ $siteSettings['phone_number'] }}</div>
                    @endif
                    @if (!empty($siteSettings['whatsapp_number']))
                        <div class="mb-1 fm-tabular">WhatsApp: {{ $siteSettings['whatsapp_number'] }}</div>
                    @endif
                    @if (!empty($storeAddressParts))
                        <div class="mt-2">{{ implode(', ', $storeAddressParts) }}</div>
                    @endif
                </div>

                <div class="col-12 col-md-4 text-md-end">
                    <div class="fw-bold text-dark mb-2">Connect With Us</div>
                    <div class="d-inline-flex gap-2">
                        @if (!empty($siteSettings['facebook_url']))
                            <a href="{{ $siteSettings['facebook_url'] }}" target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-light border" aria-label="Facebook">
                                <i class="bi bi-facebook text-primary"></i>
                            </a>
                        @endif
                        @if (!empty($siteSettings['instagram_url']))
                            <a href="{{ $siteSettings['instagram_url'] }}" target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-light border" aria-label="Instagram">
                                <i class="bi bi-instagram text-danger"></i>
                            </a>
                        @endif
                        @if (!empty($siteSettings['youtube_url']))
                            <a href="{{ $siteSettings['youtube_url'] }}" target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-light border" aria-label="YouTube">
                                <i class="bi bi-youtube text-danger"></i>
                            </a>
                        @endif
                        @if (!empty($siteSettings['whatsapp_url']))
                            <a href="{{ $siteSettings['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-light border" aria-label="WhatsApp">
                                <i class="bi bi-whatsapp text-success"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="border-top pt-3 text-center">
                &copy; {{ date('Y') }} {{ !empty($siteSettings['copyright_text']) ? $siteSettings['copyright_text'] : $siteName }}
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
