<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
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

    private function createCustomer(string $name = 'Sonia Kapoor'): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => Str::random(8).'@example.com',
            'phone' => '+91 9811122233',
            'password' => Hash::make(Str::random(16)),
            'is_active' => true,
        ]);
    }

    private function createOrderWithPayment(
        User $customer,
        string $orderNumber,
        string $method = 'cod',
        string $status = Payment::STATUS_PENDING,
        float $amount = 350.00
    ): Payment {
        $order = Order::query()->create([
            'order_number' => $orderNumber,
            'user_id' => $customer->id,
            'subtotal' => $amount,
            'total_amount' => $amount,
            'payment_method' => $method,
            'payment_status' => $status,
            'order_status' => Order::STATUS_CONFIRMED,
            'shipping_address_snapshot' => ['city' => 'Pune'],
            'ordered_at' => now(),
        ]);

        return Payment::query()->create([
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'transaction_id' => $method === 'cod' ? 'COD-'.$orderNumber : 'pay_'.Str::random(8),
            'payment_method' => $method,
            'amount' => $amount,
            'status' => $status,
            'razorpay_order_id' => $method === 'razorpay' ? 'order_'.Str::random(8) : null,
            'razorpay_payment_id' => $method === 'razorpay' ? 'pay_'.Str::random(8) : null,
            'paid_at' => $status === Payment::STATUS_PAID ? now() : null,
        ]);
    }

    public function test_guest_customer_and_staff_cannot_access_payment_management(): void
    {
        $this->get(route('admin.payments.index'))
            ->assertRedirect(route('admin.login'));

        $customer = $this->createCustomer();
        $this->actingAs($customer, 'web')
            ->get(route('admin.payments.index'))
            ->assertRedirect(route('admin.login'));

        $staff = $this->createAdmin(Admin::ROLE_STAFF);
        $this->actingAs($staff, 'admin')
            ->get(route('admin.payments.index'))
            ->assertForbidden();
    }

    public function test_admin_can_list_search_filter_and_view_payment_details(): void
    {
        $admin = $this->createAdmin(Admin::ROLE_MANAGER);
        $customer = $this->createCustomer('Rahul Mehta');

        $codPayment = $this->createOrderWithPayment($customer, 'ORD-PAY-01', 'cod', Payment::STATUS_PROCESSING, 220.00);
        $rzpPayment = $this->createOrderWithPayment($customer, 'ORD-PAY-02', 'razorpay', Payment::STATUS_PAID, 540.00);

        // Search by order number
        $this->actingAs($admin, 'admin')
            ->get(route('admin.payments.index', ['search' => 'ORD-PAY-02']))
            ->assertOk()
            ->assertSee('#ORD-PAY-02')
            ->assertDontSee('#ORD-PAY-01');

        // Search by transaction ID
        $this->actingAs($admin, 'admin')
            ->get(route('admin.payments.index', ['search' => $codPayment->transaction_id]))
            ->assertOk()
            ->assertSee('#ORD-PAY-01')
            ->assertDontSee('#ORD-PAY-02');

        // Filter by status=processing
        $this->actingAs($admin, 'admin')
            ->get(route('admin.payments.index', ['status' => Payment::STATUS_PROCESSING]))
            ->assertOk()
            ->assertSee('#ORD-PAY-01')
            ->assertDontSee('#ORD-PAY-02');

        // View payment details
        $this->actingAs($admin, 'admin')
            ->get(route('admin.payments.show', $rzpPayment))
            ->assertOk()
            ->assertSee('Payment #'.$rzpPayment->id)
            ->assertSee('Rahul Mehta')
            ->assertSee($customer->email)
            ->assertSee($rzpPayment->transaction_id)
            ->assertSee('540.00');
    }

    public function test_razorpay_verification_requires_valid_signature_and_prevents_duplicates(): void
    {
        $secret = Str::random(24);
        config()->set('services.razorpay.key_secret', $secret);

        $admin = $this->createAdmin();
        $customer = $this->createCustomer();
        $payment = $this->createOrderWithPayment($customer, 'ORD-RZP-01', 'razorpay', Payment::STATUS_PENDING, 400.00);

        // Razorpay cannot be manually marked collected via COD endpoint
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.payments.collect-cod', $payment))
            ->assertSessionHas('error');

        $this->assertSame(Payment::STATUS_PENDING, $payment->fresh()->status);

        // Invalid signature fails
        $this->actingAs($admin, 'admin')
            ->post(route('admin.payments.verify-razorpay', $payment), [
                'razorpay_order_id' => 'order_abc123',
                'razorpay_payment_id' => 'pay_xyz789',
                'razorpay_signature' => 'tampered_sig',
            ])
            ->assertSessionHas('error');

        $this->assertSame(Payment::STATUS_FAILED, $payment->fresh()->status);

        // Valid signature succeeds
        $validSignature = hash_hmac('sha256', 'order_abc123|pay_xyz789', $secret);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.payments.verify-razorpay', $payment), [
                'razorpay_order_id' => 'order_abc123',
                'razorpay_payment_id' => 'pay_xyz789',
                'razorpay_signature' => $validSignature,
            ])
            ->assertSessionHas('success');

        $payment->refresh();
        $this->assertSame(Payment::STATUS_PAID, $payment->status);
        $this->assertSame(Payment::STATUS_PAID, $payment->order->payment_status);

        // Duplicate verification on already-paid payment is blocked
        $this->actingAs($admin, 'admin')
            ->post(route('admin.payments.verify-razorpay', $payment), [
                'razorpay_order_id' => 'order_abc123',
                'razorpay_payment_id' => 'pay_xyz789',
                'razorpay_signature' => $validSignature,
            ])
            ->assertSessionHas('error');
    }

    public function test_admin_can_collect_cod_payment_and_records_admin_audit(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer();
        $payment = $this->createOrderWithPayment($customer, 'ORD-COD-01', 'cod', Payment::STATUS_PENDING, 275.00);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.payments.collect-cod', $payment))
            ->assertSessionHas('success');

        $payment->refresh();
        $this->assertSame(Payment::STATUS_PAID, $payment->status);
        $this->assertSame($admin->id, $payment->collected_by_admin_id);
        $this->assertNotNull($payment->collected_at);
        $this->assertSame(Payment::STATUS_PAID, $payment->order->payment_status);

        // Duplicate COD collection is prevented
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.payments.collect-cod', $payment))
            ->assertSessionHas('error');
    }

    public function test_razorpay_refund_requires_gateway_confirmation_and_prevents_duplicates(): void
    {
        config()->set('services.razorpay.key_id', 'rzp_test_'.Str::random(10));
        config()->set('services.razorpay.key_secret', Str::random(24));

        $admin = $this->createAdmin();
        $customer = $this->createCustomer();
        $payment = $this->createOrderWithPayment($customer, 'ORD-REF-01', 'razorpay', Payment::STATUS_PAID, 600.00);

        // Gateway failure must NOT update status to refunded
        Http::fake([
            'api.razorpay.com/*' => Http::response(['error' => ['description' => 'Gateway timeout']], 502),
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.payments.refund', $payment), [
                'refund_amount' => 600.00,
                'refund_reason' => 'Damaged produce delivered',
            ])
            ->assertSessionHas('error');

        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);

        // Confirmed gateway refund updates status and stores refund reference
        Http::fake([
            'api.razorpay.com/*' => Http::response(['id' => 'rfnd_test_999', 'status' => 'processed'], 200),
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.payments.refund', $payment), [
                'refund_amount' => 600.00,
                'refund_reason' => 'Damaged produce delivered',
            ])
            ->assertSessionHas('success');

        $payment->refresh();
        $this->assertSame(Payment::STATUS_REFUNDED, $payment->status);
        $this->assertSame('rfnd_test_999', $payment->refund_transaction_id);
        $this->assertSame($admin->id, $payment->refunded_by_admin_id);
        $this->assertSame(Payment::STATUS_REFUNDED, $payment->order->payment_status);
        $this->assertSame(Order::STATUS_RETURNED, $payment->order->fresh()->order_status);

        // Duplicate refund is blocked
        $this->actingAs($admin, 'admin')
            ->post(route('admin.payments.refund', $payment), [
                'refund_amount' => 600.00,
                'refund_reason' => 'Duplicate attempt',
            ])
            ->assertSessionHas('error');
    }
}
