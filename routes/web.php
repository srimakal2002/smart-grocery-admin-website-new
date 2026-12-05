<?php

use App\Http\Controllers\Admin\Auth\AdminLoginController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Store\AccountController;
use App\Http\Controllers\Store\Auth\CustomerAuthController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CatalogController;
use App\Http\Controllers\Store\CheckoutController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront Catalog, Auth, Cart & Checkout Routes
|--------------------------------------------------------------------------
*/
Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/shop', [CatalogController::class, 'index'])->name('store.catalog.index');
Route::get('/products/{product:slug}', [CatalogController::class, 'show'])->name('store.products.show');

Route::middleware('guest:web')->group(function () {
    Route::get('/login', [CustomerAuthController::class, 'showLoginForm'])->name('store.login');
    Route::post('/login', [CustomerAuthController::class, 'login'])->name('store.login.submit');
    Route::get('/register', [CustomerAuthController::class, 'showRegisterForm'])->name('store.register');
    Route::post('/register', [CustomerAuthController::class, 'register'])->name('store.register.submit');
});

Route::post('/logout', [CustomerAuthController::class, 'logout'])
    ->middleware('auth:web')
    ->name('store.logout');

Route::middleware('customer.active')->prefix('cart')->name('store.cart.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::post('/add', [CartController::class, 'add'])->name('add');
    Route::patch('/update', [CartController::class, 'update'])->name('update');
    Route::delete('/remove/{product}', [CartController::class, 'remove'])->name('remove');
    Route::post('/coupon', [CartController::class, 'applyCoupon'])->name('coupon.apply');
    Route::delete('/coupon', [CartController::class, 'removeCoupon'])->name('coupon.remove');
});

Route::middleware(['auth:web', 'customer.active'])->prefix('checkout')->name('store.checkout.')->group(function () {
    Route::get('/', [CheckoutController::class, 'index'])->name('index');
    Route::post('/', [CheckoutController::class, 'store'])->name('store');
    Route::get('/razorpay/{order}', [CheckoutController::class, 'razorpay'])->name('razorpay');
    Route::post('/razorpay/{order}/verify', [CheckoutController::class, 'verifyRazorpay'])->name('razorpay.verify');
    Route::get('/success/{order}', [CheckoutController::class, 'success'])->name('success');
});

Route::middleware(['auth:web', 'customer.active'])->prefix('account')->name('store.account.')->group(function () {
    Route::get('/profile', [AccountController::class, 'profile'])->name('profile');
    Route::put('/profile', [AccountController::class, 'updateProfile'])->name('profile.update');
    Route::post('/addresses', [AccountController::class, 'storeAddress'])->name('addresses.store');
    Route::delete('/addresses/{address}', [AccountController::class, 'destroyAddress'])->name('addresses.destroy');
    Route::get('/orders', [AccountController::class, 'orders'])->name('orders');
    Route::get('/orders/{order}', [AccountController::class, 'showOrder'])->name('orders.show');
});

/*
|--------------------------------------------------------------------------
| Admin Panel Routes (Separate Auth Guard & RBAC Protected)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    // Guest Admin Authentication Routes
    Route::middleware('admin.guest')->group(function () {
        Route::get('/login', [AdminLoginController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AdminLoginController::class, 'login'])->name('login.submit');

        // One-time Super Admin bootstrap setup when admins table is empty
        Route::get('/setup', [AdminLoginController::class, 'showSetupForm'])->name('setup');
        Route::post('/setup', [AdminLoginController::class, 'storeSetup'])->name('setup.submit');
    });

    // Protected Admin Routes
    Route::middleware(['admin.auth', 'admin.role:super_admin,manager,staff'])->group(function () {
        Route::get('/', fn () => redirect()->route('admin.dashboard'));
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/logout', [AdminLoginController::class, 'logout'])->name('logout');

        // Catalog, Customer, Order, Payment & Coupon Management (Super Admin & Store Manager)
        Route::middleware('admin.role:super_admin,manager')->group(function () {
            Route::resource('categories', CategoryController::class)->except(['show']);

            Route::resource('products', ProductController::class);
            Route::patch('products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])
                ->name('products.toggle-status');
            Route::patch('products/{product}/stock', [ProductController::class, 'updateStock'])
                ->name('products.update-stock');
            Route::patch('products/{product}/images/{image}/primary', [ProductController::class, 'setPrimaryImage'])
                ->name('products.images.primary');
            Route::delete('products/{product}/images/{image}', [ProductController::class, 'destroyImage'])
                ->name('products.images.destroy');

            Route::resource('customers', CustomerController::class)->only(['index', 'show', 'edit', 'update']);
            Route::patch('customers/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])
                ->name('customers.toggle-status');
            Route::get('customers/{customer}/orders', [CustomerController::class, 'orders'])
                ->name('customers.orders');

            Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])
                ->name('orders.update-status');
            Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])
                ->name('orders.invoice');
            Route::get('orders/{order}/invoice/download', [OrderController::class, 'downloadInvoice'])
                ->name('orders.invoice.download');

            Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
            Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
            Route::post('payments/{payment}/verify-razorpay', [PaymentController::class, 'verifyRazorpay'])
                ->name('payments.verify-razorpay');
            Route::patch('payments/{payment}/collect-cod', [PaymentController::class, 'collectCod'])
                ->name('payments.collect-cod');
            Route::post('payments/{payment}/refund', [PaymentController::class, 'refund'])
                ->name('payments.refund');

            Route::resource('coupons', CouponController::class);
            Route::patch('coupons/{coupon}/toggle-status', [CouponController::class, 'toggleStatus'])
                ->name('coupons.toggle-status');

            Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
            Route::put('settings/general', [SettingController::class, 'updateGeneral'])->name('settings.general.update');
            Route::put('settings/store', [SettingController::class, 'updateStore'])->name('settings.store.update');
            Route::put('settings/delivery', [SettingController::class, 'updateDelivery'])->name('settings.delivery.update');
            Route::put('settings/social', [SettingController::class, 'updateSocial'])->name('settings.social.update');
            Route::put('settings/payment', [SettingController::class, 'updatePayment'])->name('settings.payment.update');
            Route::put('settings/seo', [SettingController::class, 'updateSeo'])->name('settings.seo.update');
        });
    });
});
