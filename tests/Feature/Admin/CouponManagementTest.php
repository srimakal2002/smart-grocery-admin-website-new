<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\CouponService;
use App\Services\OrderService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class CouponManagementTest extends TestCase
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

    private function createCustomer(string $name = 'Priya Nair'): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => Str::random(8).'@example.com',
            'phone' => '+91 9822001122',
            'password' => Hash::make(Str::random(16)),
            'is_active' => true,
        ]);
    }

    private function createProduct(float $price = 250.00, int $stock = 30): Product
    {
        $category = Category::query()->create([
            'name' => 'Fresh Staples '.Str::random(4),
            'slug' => 'fresh-staples-'.Str::lower(Str::random(6)),
            'status' => 'active',
        ]);

        return Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Organic Basmati Rice',
            'slug' => 'organic-basmati-rice-'.Str::lower(Str::random(6)),
            'sku' => 'RICE-'.strtoupper(Str::random(6)),
            'regular_price' => $price,
            'stock_quantity' => $stock,
            'low_stock_threshold' => 5,
            'unit' => 'kg',
            'status' => 'active',
        ]);
    }

    public function test_guest_customer_and_staff_cannot_access_coupon_management(): void
    {
        $this->get(route('admin.coupons.index'))
            ->assertRedirect(route('admin.login'));

        $customer = $this->createCustomer();
        $this->actingAs($customer, 'web')
            ->get(route('admin.coupons.index'))
            ->assertRedirect(route('admin.login'));

        $staff = $this->createAdmin(Admin::ROLE_STAFF);
        $this->actingAs($staff, 'admin')
            ->get(route('admin.coupons.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_update_toggle_and_delete_coupons(): void
    {
        $admin = $this->createAdmin(Admin::ROLE_MANAGER);

        // Create percentage coupon
        $this->actingAs($admin, 'admin')
            ->post(route('admin.coupons.store'), [
                'code' => 'fresh20',
                'description' => '20% off weekend groceries',
                'type' => Coupon::TYPE_PERCENTAGE,
                'value' => 20,
                'min_order_amount' => 300,
                'max_discount_amount' => 150,
                'usage_limit' => 50,
                'per_customer_limit' => 2,
                'starts_at' => now()->subHour()->format('Y-m-d\TH:i'),
                'expires_at' => now()->addDays(7)->format('Y-m-d\TH:i'),
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.coupons.index'))
            ->assertSessionHas('success');

        $coupon = Coupon::query()->where('code', 'FRESH20')->first();
        $this->assertNotNull($coupon);
        $this->assertSame('20.00', (string) $coupon->value);
        $this->assertSame('150.00', (string) $coupon->max_discount_amount);
        $this->assertSame(2, $coupon->per_customer_limit);

        // Duplicate code is rejected
        $this->actingAs($admin, 'admin')
            ->post(route('admin.coupons.store'), [
                'code' => 'FRESH20',
                'type' => Coupon::TYPE_FIXED,
                'value' => 50,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('code');

        // Percentage above 100 is rejected
        $this->actingAs($admin, 'admin')
            ->post(route('admin.coupons.store'), [
                'code' => 'BADPCT',
                'type' => Coupon::TYPE_PERCENTAGE,
                'value' => 120,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('value');

        // Search and view details
        $this->actingAs($admin, 'admin')
            ->get(route('admin.coupons.index', ['search' => 'FRESH20']))
            ->assertOk()
            ->assertSee('FRESH20');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.coupons.show', $coupon))
            ->assertOk()
            ->assertSee('FRESH20')
            ->assertSee('20% off weekend groceries');

        // Update coupon
        $this->actingAs($admin, 'admin')
            ->put(route('admin.coupons.update', $coupon), [
                'code' => 'FRESH25',
                'description' => 'Updated weekend promo',
                'type' => Coupon::TYPE_FIXED,
                'value' => 100,
                'min_order_amount' => 400,
                'usage_limit' => 25,
                'per_customer_limit' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.coupons.index'))
            ->assertSessionHas('success');

        $coupon->refresh();
        $this->assertSame('FRESH25', $coupon->code);
        $this->assertSame(Coupon::TYPE_FIXED, $coupon->type);
        $this->assertNull($coupon->max_discount_amount);

        // Toggle active/inactive
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.coupons.toggle-status', $coupon))
            ->assertSessionHas('success');
        $this->assertFalse($coupon->fresh()->is_active);

        // Delete unused coupon
        $this->actingAs($admin, 'admin')
            ->delete(route('admin.coupons.destroy', $coupon))
            ->assertRedirect(route('admin.coupons.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('coupons', ['id' => $coupon->id]);
    }

    public function test_percentage_and_fixed_discount_calculations_respect_caps(): void
    {
        $service = app(CouponService::class);
        $customer = $this->createCustomer();

        // Percentage 20% on 1000 = 200, capped at 120
        $pctCoupon = Coupon::query()->create([
            'code' => 'PCT20',
            'type' => Coupon::TYPE_PERCENTAGE,
            'value' => 20,
            'min_order_amount' => 100,
            'max_discount_amount' => 120,
            'is_active' => true,
        ]);

        $pctResult = $service->validateAndCalculate('pct20', $customer, 1000.00);
        $this->assertSame(120.00, $pctResult['discount_amount']);

        // Fixed 300 on 220 subtotal -> capped at 220 (never negative)
        $fixedCoupon = Coupon::query()->create([
            'code' => 'FLAT300',
            'type' => Coupon::TYPE_FIXED,
            'value' => 300,
            'min_order_amount' => 0,
            'is_active' => true,
        ]);

        $fixedResult = $service->validateAndCalculate('FLAT300', $customer, 220.00);
        $this->assertSame(220.00, $fixedResult['discount_amount']);
    }

    public function test_coupon_validation_enforces_expiry_schedule_and_minimum_order_amount(): void
    {
        $service = app(CouponService::class);
        $customer = $this->createCustomer();

        Coupon::query()->create([
            'code' => 'EXPIRED10',
            'type' => Coupon::TYPE_FIXED,
            'value' => 50,
            'expires_at' => now()->subMinute(),
            'is_active' => true,
        ]);

        try {
            $service->validateAndCalculate('EXPIRED10', $customer, 500.00);
            $this->fail('Expected expired coupon exception.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('expired', strtolower($e->getMessage()));
        }

        Coupon::query()->create([
            'code' => 'FUTURE10',
            'type' => Coupon::TYPE_FIXED,
            'value' => 50,
            'starts_at' => now()->addDay(),
            'is_active' => true,
        ]);

        try {
            $service->validateAndCalculate('FUTURE10', $customer, 500.00);
            $this->fail('Expected not-started coupon exception.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('not active yet', strtolower($e->getMessage()));
        }

        Coupon::query()->create([
            'code' => 'MIN500',
            'type' => Coupon::TYPE_FIXED,
            'value' => 75,
            'min_order_amount' => 500,
            'is_active' => true,
        ]);

        try {
            $service->validateAndCalculate('MIN500', $customer, 499.99);
            $this->fail('Expected minimum order amount exception.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('minimum order amount', strtolower($e->getMessage()));
        }
    }

    public function test_usage_limit_and_per_customer_limit_prevent_excess_and_duplicate_redemptions(): void
    {
        $customerA = $this->createCustomer('Customer A');
        $customerB = $this->createCustomer('Customer B');
        $product = $this->createProduct(200.00, 50);

        $coupon = Coupon::query()->create([
            'code' => 'ONCEPERUSER',
            'type' => Coupon::TYPE_FIXED,
            'value' => 40,
            'min_order_amount' => 100,
            'usage_limit' => 2,
            'per_customer_limit' => 1,
            'is_active' => true,
        ]);

        $orderService = app(OrderService::class);

        // Customer A redeems once
        $orderA = $orderService->placeOrder(
            customer: $customerA,
            lineItems: [['product_id' => $product->id, 'quantity' => 1]],
            shippingAddress: ['address_line_1' => '12 Park Ave', 'city' => 'Mumbai'],
            couponCode: 'ONCEPERUSER'
        );

        $this->assertSame(160.00, (float) $orderA->total_amount);
        $this->assertSame(1, $coupon->fresh()->used_count);

        // Customer A tries to reuse same coupon -> blocked by per_customer_limit
        try {
            $orderService->placeOrder(
                customer: $customerA,
                lineItems: [['product_id' => $product->id, 'quantity' => 1]],
                shippingAddress: ['address_line_1' => '12 Park Ave', 'city' => 'Mumbai'],
                couponCode: 'ONCEPERUSER'
            );
            $this->fail('Expected per-customer usage limit exception.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('per-customer', strtolower($e->getMessage()));
        }

        // Customer B can redeem (total limit is 2)
        $orderB = $orderService->placeOrder(
            customer: $customerB,
            lineItems: [['product_id' => $product->id, 'quantity' => 1]],
            shippingAddress: ['address_line_1' => '88 Hill Rd', 'city' => 'Pune'],
            couponCode: 'ONCEPERUSER'
        );

        $this->assertSame(160.00, (float) $orderB->total_amount);
        $this->assertSame(2, $coupon->fresh()->used_count);

        // Third customer blocked by global usage_limit
        $customerC = $this->createCustomer('Customer C');
        try {
            $orderService->placeOrder(
                customer: $customerC,
                lineItems: [['product_id' => $product->id, 'quantity' => 1]],
                shippingAddress: ['address_line_1' => '55 MG Rd', 'city' => 'Delhi'],
                couponCode: 'ONCEPERUSER'
            );
            $this->fail('Expected global usage limit exception.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('maximum usage limit', strtolower($e->getMessage()));
        }

        // Redeemed coupon cannot be deleted by admin
        $admin = $this->createAdmin();
        $this->actingAs($admin, 'admin')
            ->delete(route('admin.coupons.destroy', $coupon))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('coupons', ['id' => $coupon->id]);
    }

    public function test_storefront_cart_and_checkout_apply_remove_and_enforce_server_side_coupon_totals(): void
    {
        Setting::setValue('delivery_charge', '30');

        $customer = $this->createCustomer('Rohan Verma');
        $product = $this->createProduct(250.00, 20);

        $coupon = Coupon::query()->create([
            'code' => 'SAVE20',
            'type' => Coupon::TYPE_PERCENTAGE,
            'value' => 20,
            'min_order_amount' => 400,
            'max_discount_amount' => 80,
            'per_customer_limit' => 1,
            'is_active' => true,
        ]);

        // Add 2 items = 500 subtotal
        $this->actingAs($customer, 'web')
            ->post(route('store.cart.add'), [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertSessionHas('success');

        // Apply coupon via AJAX JSON endpoint -> 20% of 500 = 100, capped at 80; total = 500 - 80 + 30 = 450
        $this->actingAs($customer, 'web')
            ->postJson(route('store.cart.coupon.apply'), [
                'coupon_code' => 'save20',
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'subtotal' => 500.00,
                'discount_amount' => 80.00,
                'delivery_charge' => 30.00,
                'total_amount' => 450.00,
            ]);

        // Remove coupon
        $this->actingAs($customer, 'web')
            ->deleteJson(route('store.cart.coupon.remove'))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'discount_amount' => 0.00,
                'total_amount' => 530.00,
            ]);

        // Re-apply coupon before checkout
        $this->actingAs($customer, 'web')
            ->post(route('store.cart.coupon.apply'), [
                'coupon_code' => 'SAVE20',
            ])
            ->assertSessionHas('success');

        // Checkout page renders server totals
        $this->actingAs($customer, 'web')
            ->get(route('store.checkout.index'))
            ->assertOk()
            ->assertSee('SAVE20')
            ->assertSee('450.00');

        // Place order attempting to spoof discount_amount=9999 client-side -> server overrides with 80.00
        $response = $this->actingAs($customer, 'web')
            ->post(route('store.checkout.store'), [
                'recipient_name' => 'Rohan Verma',
                'phone' => '+91 9822001122',
                'address_line_1' => '42 Lotus Residency',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'postal_code' => '560001',
                'payment_method' => 'cod',
                'discount_amount' => 9999.00,
                'total_amount' => 1.00,
            ]);

        $order = Order::query()->where('user_id', $customer->id)->first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('store.checkout.success', $order));

        $this->assertSame($coupon->id, $order->coupon_id);
        $this->assertSame('500.00', (string) $order->subtotal);
        $this->assertSame('80.00', (string) $order->discount_amount);
        $this->assertSame('30.00', (string) $order->delivery_charge);
        $this->assertSame('450.00', (string) $order->total_amount);

        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $coupon->id,
            'user_id' => $customer->id,
            'order_id' => $order->id,
            'discount_amount' => '80.00',
        ]);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(18, $product->fresh()->stock_quantity);
        $this->assertEmpty(session('cart', []));
        $this->assertNull(session('applied_coupon_code'));
    }
}
