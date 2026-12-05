<?php

namespace Tests\Feature\Store;

use App\Models\Admin;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerStorefrontIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $role = Admin::ROLE_SUPER_ADMIN): Admin
    {
        return Admin::query()->create([
            'name' => 'Admin '.ucfirst($role),
            'email' => Str::random(8).'@freshmart.local',
            'password' => Hash::make(Str::random(16)),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function createCategory(string $name = 'Fresh Produce', string $status = 'active'): Category
    {
        return Category::query()->create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'status' => $status,
        ]);
    }

    private function createProduct(Category $category, array $overrides = []): Product
    {
        return Product::query()->create(array_merge([
            'category_id' => $category->id,
            'name' => 'Organic Apples',
            'slug' => 'organic-apples-'.Str::lower(Str::random(5)),
            'sku' => 'APL-'.strtoupper(Str::random(6)),
            'regular_price' => 120.00,
            'discount_price' => null,
            'stock_quantity' => 25,
            'low_stock_threshold' => 5,
            'unit' => 'kg',
            'status' => 'active',
        ], $overrides));
    }

    public function test_customer_registration_login_logout_and_deactivated_user_blocking(): void
    {
        // Guest registration creates active user and logs in
        $this->post(route('store.register.submit'), [
            'name' => 'Kavya Rao',
            'email' => 'kavya@example.com',
            'phone' => '+91 9876501234',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])
            ->assertRedirect(route('home'))
            ->assertSessionHas('success');

        $customer = User::query()->where('email', 'kavya@example.com')->firstOrFail();
        $this->assertTrue($customer->is_active);
        $this->assertAuthenticatedAs($customer, 'web');

        // Logout customer
        $this->post(route('store.logout'))
            ->assertRedirect(route('home'));
        $this->assertGuest('web');

        // Admin deactivates customer -> login must be blocked
        $admin = $this->createAdmin();
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.customers.toggle-status', $customer))
            ->assertSessionHas('success');
        $this->assertFalse($customer->fresh()->is_active);

        $this->post(route('store.login.submit'), [
            'email' => 'kavya@example.com',
            'password' => 'StrongPass123!',
        ])
            ->assertSessionHasErrors('email');
        $this->assertGuest('web');

        // Reactivate -> login succeeds
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.customers.toggle-status', $customer));

        $this->post(route('store.login.submit'), [
            'email' => 'kavya@example.com',
            'password' => 'StrongPass123!',
        ])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($customer, 'web');
    }

    public function test_admin_catalog_changes_reflect_on_storefront_and_hide_inactive_products_or_categories(): void
    {
        $admin = $this->createAdmin(Admin::ROLE_MANAGER);
        $activeCategory = $this->createCategory('Organic Fruits', 'active');
        $inactiveCategory = $this->createCategory('Hidden Seasonal', 'inactive');

        // Admin creates a product via Admin ProductController
        $this->actingAs($admin, 'admin')
            ->post(route('admin.products.store'), [
                'category_id' => $activeCategory->id,
                'name' => 'Alphonso Mango',
                'slug' => 'alphonso-mango',
                'sku' => 'MANGO-001',
                'description' => 'Sweet farm mangoes',
                'regular_price' => 300.00,
                'discount_price' => 250.00,
                'stock_quantity' => 15,
                'low_stock_threshold' => 3,
                'unit' => 'kg',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.products.index'));

        $hiddenProduct = $this->createProduct($inactiveCategory, [
            'name' => 'Secret Plum',
            'slug' => 'secret-plum',
            'status' => 'active',
        ]);
        $inactiveProduct = $this->createProduct($activeCategory, [
            'name' => 'Draft Pear',
            'slug' => 'draft-pear',
            'status' => 'inactive',
        ]);

        // Storefront shows active product in active category, hides inactive ones
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Alphonso Mango')
            ->assertDontSee('Secret Plum')
            ->assertDontSee('Draft Pear');

        // Search and category filter work
        $this->get(route('store.catalog.index', ['category' => $activeCategory->slug, 'search' => 'MANGO-001']))
            ->assertOk()
            ->assertSee('Alphonso Mango');

        // Product details work for active product and 404 for inactive product/category
        $mango = Product::query()->where('slug', 'alphonso-mango')->firstOrFail();
        $this->get(route('store.products.show', $mango))
            ->assertOk()
            ->assertSee('Alphonso Mango')
            ->assertSee('250.00');

        $this->get(route('store.products.show', $hiddenProduct))->assertNotFound();
        $this->get(route('store.products.show', $inactiveProduct))->assertNotFound();

        // Adding inactive-category product to cart is blocked
        $this->post(route('store.cart.add'), ['product_id' => $hiddenProduct->id, 'quantity' => 1])
            ->assertSessionHas('error');
    }

    public function test_authenticated_cart_persists_in_database_and_merges_guest_cart_on_login(): void
    {
        $category = $this->createCategory();
        $product = $this->createProduct($category, ['regular_price' => 150.00, 'stock_quantity' => 20]);
        $customer = User::query()->create([
            'name' => 'Meera Iyer',
            'email' => 'meera@example.com',
            'phone' => '+91 9811122233',
            'password' => Hash::make('Secret1234!'),
            'is_active' => true,
        ]);

        // Guest adds item to cart
        $this->post(route('store.cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertSessionHas('success');

        // Login merges guest cart into DB carts & cart_items tables
        $this->post(route('store.login.submit'), [
            'email' => 'meera@example.com',
            'password' => 'Secret1234!',
        ])->assertRedirect(route('home'));

        $cart = Cart::query()->where('user_id', $customer->id)->first();
        $this->assertNotNull($cart);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        // Update quantity in DB cart
        $this->actingAs($customer, 'web')
            ->patch(route('store.cart.update'), [
                'quantities' => [$product->id => 4],
            ])
            ->assertRedirect(route('store.cart.index'));

        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 4,
        ]);
    }

    public function test_end_to_end_razorpay_checkout_verification_and_admin_order_cancellation_stock_restore(): void
    {
        $secretVal = 'rzp_integration_secret_'.Str::random(12);
        Setting::setValue('delivery_enabled', '1', 'delivery');
        Setting::setValue('delivery_charge', '25.00', 'delivery');
        Setting::setValue('razorpay_enabled', '1', 'payment');
        config()->set('services.razorpay.key_id', 'rzp_test_public_123');
        config()->set('services.razorpay.key_secret', $secretVal);

        $admin = $this->createAdmin();
        $category = $this->createCategory();
        $product = $this->createProduct($category, ['regular_price' => 400.00, 'stock_quantity' => 10]);

        Coupon::query()->create([
            'code' => 'RZP50',
            'type' => Coupon::TYPE_FIXED,
            'value' => 50,
            'min_order_amount' => 200,
            'is_active' => true,
        ]);

        $customer = User::query()->create([
            'name' => 'Arjun Mehta',
            'email' => 'arjun@example.com',
            'phone' => '+91 9822334455',
            'password' => Hash::make('Pass123456!'),
            'is_active' => true,
        ]);

        // Add product & coupon, then submit Razorpay checkout
        $this->actingAs($customer, 'web')
            ->post(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 2]);
        $this->actingAs($customer, 'web')
            ->post(route('store.cart.coupon.apply'), ['coupon_code' => 'RZP50']);

        $response = $this->actingAs($customer, 'web')
            ->post(route('store.checkout.store'), [
                'recipient_name' => 'Arjun Mehta',
                'phone' => '+91 9822334455',
                'address_line_1' => '18 Lake View Rd',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'postal_code' => '560002',
                'payment_method' => 'razorpay',
            ]);

        $order = Order::query()->where('user_id', $customer->id)->firstOrFail();
        $response->assertRedirect(route('store.checkout.razorpay', $order));

        // Stock deducted: 10 - 2 = 8; total = 800 - 50 + 25 = 775
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertSame('775.00', (string) $order->total_amount);
        $this->assertSame('pending', $order->payment_status);

        // Razorpay page must NEVER expose key_secret
        $this->actingAs($customer, 'web')
            ->get(route('store.checkout.razorpay', $order))
            ->assertOk()
            ->assertDontSee($secretVal);

        // Invalid signature is rejected and payment stays unpaid (marked failed)
        $this->actingAs($customer, 'web')
            ->post(route('store.checkout.razorpay.verify', $order), [
                'razorpay_order_id' => 'order_test_1',
                'razorpay_payment_id' => 'pay_test_1',
                'razorpay_signature' => 'invalid_signature',
            ])
            ->assertRedirect(route('store.checkout.razorpay', $order))
            ->assertSessionHas('error');
        $this->assertSame('failed', $order->fresh()->payment_status);

        // Valid HMAC-SHA256 signature succeeds and links transaction to Admin Payments & Customer Orders
        $validSignature = hash_hmac('sha256', 'order_test_1|pay_test_1', $secretVal);
        $this->actingAs($customer, 'web')
            ->post(route('store.checkout.razorpay.verify', $order), [
                'razorpay_order_id' => 'order_test_1',
                'razorpay_payment_id' => 'pay_test_1',
                'razorpay_signature' => $validSignature,
            ])
            ->assertRedirect(route('store.checkout.success', $order))
            ->assertSessionHas('success');

        $this->assertSame('paid', $order->fresh()->payment_status);
        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame('paid', $payment->status);
        $this->assertSame('pay_test_1', $payment->transaction_id);

        // Visible in customer order history and admin order/payment panels
        $this->actingAs($customer, 'web')
            ->get(route('store.account.orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('pay_test_1');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.payments.show', $payment))
            ->assertOk()
            ->assertSee('pay_test_1');

        // Admin cancels order -> stock is restored back to 10
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.orders.update-status', $order), [
                'order_status' => Order::STATUS_CANCELLED,
            ])
            ->assertSessionHas('success');

        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertSame('cancelled', $order->fresh()->order_status);
    }

    public function test_customer_cannot_access_another_customers_order_or_address(): void
    {
        $category = $this->createCategory();
        $product = $this->createProduct($category);

        $customerA = User::query()->create([
            'name' => 'Customer One',
            'email' => 'one@example.com',
            'phone' => '+91 9000000001',
            'password' => Hash::make('Pass12345!'),
            'is_active' => true,
        ]);
        $customerB = User::query()->create([
            'name' => 'Customer Two',
            'email' => 'two@example.com',
            'phone' => '+91 9000000002',
            'password' => Hash::make('Pass12345!'),
            'is_active' => true,
        ]);

        $addressA = CustomerAddress::query()->create([
            'user_id' => $customerA->id,
            'label' => 'Home',
            'recipient_name' => 'Customer One',
            'phone' => '+91 9000000001',
            'address_line_1' => '11 First St',
            'city' => 'Pune',
            'state' => 'MH',
            'postal_code' => '411001',
            'is_default' => true,
        ]);

        $orderA = Order::query()->create([
            'order_number' => 'ORD-ISOLATE1',
            'user_id' => $customerA->id,
            'subtotal' => 120,
            'discount_amount' => 0,
            'delivery_charge' => 0,
            'total_amount' => 120,
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'order_status' => Order::STATUS_PENDING,
            'shipping_address_snapshot' => ['address_line_1' => '11 First St'],
            'ordered_at' => now(),
        ]);

        // Customer B is forbidden from viewing Customer A's order, razorpay page, success page, or deleting address
        $this->actingAs($customerB, 'web')->get(route('store.account.orders.show', $orderA))->assertForbidden();
        $this->actingAs($customerB, 'web')->get(route('store.checkout.success', $orderA))->assertForbidden();
        $this->actingAs($customerB, 'web')->get(route('store.checkout.razorpay', $orderA))->assertForbidden();
        $this->actingAs($customerB, 'web')->delete(route('store.account.addresses.destroy', $addressA))->assertForbidden();

        // Customer B updating profile works cleanly
        $this->actingAs($customerB, 'web')
            ->put(route('store.account.profile.update'), [
                'name' => 'Customer Two Updated',
                'email' => 'two@example.com',
                'phone' => '+91 9000000099',
            ])
            ->assertRedirect(route('store.account.profile'));
        $this->assertSame('Customer Two Updated', $customerB->fresh()->name);
    }
}
