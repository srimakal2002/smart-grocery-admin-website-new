<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentVerificationService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderManagementTest extends TestCase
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

    private function createCustomer(string $name = 'Kavya Rao'): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => Str::random(8).'@example.com',
            'phone' => '+91 9876500001',
            'password' => Hash::make(Str::random(16)),
            'is_active' => true,
        ]);
    }

    private function createProduct(int $stock = 25, float $price = 120.00): Product
    {
        $category = Category::query()->create([
            'name' => 'Organic Produce '.Str::random(4),
            'slug' => 'organic-produce-'.Str::lower(Str::random(6)),
            'status' => 'active',
        ]);

        return Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Fresh Tomatoes',
            'slug' => 'fresh-tomatoes-'.Str::lower(Str::random(6)),
            'sku' => 'VEG-'.strtoupper(Str::random(6)),
            'regular_price' => $price,
            'stock_quantity' => $stock,
            'low_stock_threshold' => 5,
            'unit' => 'kg',
            'status' => 'active',
        ]);
    }

    public function test_guest_customer_and_staff_cannot_access_order_management(): void
    {
        $this->get(route('admin.orders.index'))
            ->assertRedirect(route('admin.login'));

        $customer = $this->createCustomer();
        $this->actingAs($customer, 'web')
            ->get(route('admin.orders.index'))
            ->assertRedirect(route('admin.login'));

        $staff = $this->createAdmin(Admin::ROLE_STAFF);
        $this->actingAs($staff, 'admin')
            ->get(route('admin.orders.index'))
            ->assertForbidden();
    }

    public function test_admin_can_list_search_and_filter_orders(): void
    {
        $admin = $this->createAdmin(Admin::ROLE_MANAGER);
        $customerA = $this->createCustomer('Ananya Sen');
        $customerB = $this->createCustomer('Vikram Das');

        Order::query()->create([
            'order_number' => 'ORD-ALPHA01',
            'user_id' => $customerA->id,
            'subtotal' => 240.00,
            'delivery_charge' => 20.00,
            'total_amount' => 260.00,
            'payment_method' => 'razorpay',
            'payment_status' => 'paid',
            'order_status' => Order::STATUS_CONFIRMED,
            'shipping_address_snapshot' => ['city' => 'Pune'],
            'ordered_at' => now(),
        ]);

        Order::query()->create([
            'order_number' => 'ORD-BETA02',
            'user_id' => $customerB->id,
            'subtotal' => 150.00,
            'delivery_charge' => 0.00,
            'total_amount' => 150.00,
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'order_status' => Order::STATUS_PENDING,
            'shipping_address_snapshot' => ['city' => 'Delhi'],
            'ordered_at' => now()->subDays(5),
        ]);

        // Search by customer name
        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index', ['search' => 'Ananya']))
            ->assertOk()
            ->assertSee('#ORD-ALPHA01')
            ->assertDontSee('#ORD-BETA02');

        // Filter by payment method and status
        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index', [
                'payment_method' => 'cod',
                'payment_status' => 'pending',
                'order_status' => Order::STATUS_PENDING,
            ]))
            ->assertOk()
            ->assertSee('#ORD-BETA02')
            ->assertDontSee('#ORD-ALPHA01');

        // Filter by date range
        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index', [
                'date_from' => now()->toDateString(),
                'date_to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('#ORD-ALPHA01')
            ->assertDontSee('#ORD-BETA02');
    }

    public function test_order_details_displays_customer_items_totals_and_payment(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer('Deepak Joshi');
        $product = $this->createProduct(20, 100.00);

        $order = app(OrderService::class)->placeOrder(
            $customer,
            [['product_id' => $product->id, 'quantity' => 2]],
            [
                'recipient_name' => 'Deepak Joshi',
                'phone' => '+91 9876500001',
                'address_line_1' => '15 Green Park',
                'city' => 'Jaipur',
                'state' => 'Rajasthan',
                'postal_code' => '302001',
            ],
            'cod',
            10.00,
            25.00
        );

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('#'.$order->order_number)
            ->assertSee('Deepak Joshi')
            ->assertSee('15 Green Park')
            ->assertSee($product->name)
            ->assertSee('200.00')
            ->assertSee('215.00')
            ->assertSee('COD-'.$order->order_number);
    }

    public function test_order_placement_deducts_stock_and_prevents_negative_stock(): void
    {
        $customer = $this->createCustomer();
        $product = $this->createProduct(3, 80.00);
        $service = app(OrderService::class);

        $order = $service->placeOrder(
            $customer,
            [['product_id' => $product->id, 'quantity' => 2]],
            ['address_line_1' => '10 Market Rd', 'city' => 'Kochi']
        );

        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->assertSame(Order::STATUS_PENDING, $order->order_status);

        $this->expectException(DomainException::class);
        $service->placeOrder(
            $customer,
            [['product_id' => $product->id, 'quantity' => 2]],
            ['address_line_1' => '10 Market Rd', 'city' => 'Kochi']
        );
    }

    public function test_admin_can_update_order_status_and_cancellation_restores_stock(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer();
        $product = $this->createProduct(10, 50.00);

        $order = app(OrderService::class)->placeOrder(
            $customer,
            [['product_id' => $product->id, 'quantity' => 4]],
            ['address_line_1' => '88 Lake View', 'city' => 'Hyderabad']
        );

        $this->assertSame(6, $product->fresh()->stock_quantity);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.orders.update-status', $order), [
                'order_status' => Order::STATUS_CONFIRMED,
            ])
            ->assertSessionHas('success');

        $this->assertSame(Order::STATUS_CONFIRMED, $order->fresh()->order_status);
        $this->assertSame(6, $product->fresh()->stock_quantity);

        // Cancel order -> stock must be restored back to 10
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.orders.update-status', $order), [
                'order_status' => Order::STATUS_CANCELLED,
            ])
            ->assertSessionHas('success');

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->order_status);
        $this->assertSame(10, $product->fresh()->stock_quantity);

        // Attempting to change an already cancelled order must fail without restoring stock again
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.orders.update-status', $order), [
                'order_status' => Order::STATUS_PROCESSING,
            ])
            ->assertSessionHas('error');

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->order_status);
        $this->assertSame(10, $product->fresh()->stock_quantity);
    }

    public function test_razorpay_payment_requires_valid_server_side_signature(): void
    {
        $secret = Str::random(24);
        config()->set('services.razorpay.key_secret', $secret);

        $customer = $this->createCustomer();
        $product = $this->createProduct(10, 100.00);

        $order = app(OrderService::class)->placeOrder(
            $customer,
            [['product_id' => $product->id, 'quantity' => 1]],
            ['city' => 'Chennai'],
            'razorpay'
        );

        $verifier = app(PaymentVerificationService::class);
        $rzpOrderId = 'order_test_123';
        $rzpPaymentId = 'pay_test_456';

        // Tampered signature must fail and never mark payment as paid
        try {
            $verifier->verifyRazorpayPayment($order, $rzpOrderId, $rzpPaymentId, 'invalid_signature');
            $this->fail('Expected DomainException on invalid Razorpay signature.');
        } catch (DomainException) {
            $this->assertSame('failed', $order->fresh()->payment_status);
        }

        // Valid HMAC-SHA256 signature succeeds
        $validSignature = hash_hmac('sha256', $rzpOrderId.'|'.$rzpPaymentId, $secret);
        $payment = $verifier->verifyRazorpayPayment($order, $rzpOrderId, $rzpPaymentId, $validSignature);

        $this->assertInstanceOf(Payment::class, $payment);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame($rzpPaymentId, $payment->transaction_id);
    }

    public function test_admin_can_view_and_download_order_invoice_pdf(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer('Neha Kulkarni');
        $product = $this->createProduct(10, 75.00);

        $order = app(OrderService::class)->placeOrder(
            $customer,
            [['product_id' => $product->id, 'quantity' => 2]],
            ['address_line_1' => '9 Blossom St', 'city' => 'Nagpur'],
            'cod',
            0.00,
            25.00
        );

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.invoice', $order))
            ->assertOk()
            ->assertSee('INV-'.$order->order_number)
            ->assertSee('Neha Kulkarni')
            ->assertSee('175.00');

        $downloadResponse = $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.invoice.download', $order));

        $downloadResponse->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', (string) $downloadResponse->getContent());
    }
}
