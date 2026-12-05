<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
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

    private function createCustomer(array $overrides = []): User
    {
        return User::query()->create(array_merge([
            'name' => 'Priya Sharma',
            'email' => Str::random(8).'@example.com',
            'phone' => '+91 9876543210',
            'password' => Hash::make(Str::random(16)),
            'is_active' => true,
        ], $overrides));
    }

    public function test_guest_customer_and_staff_cannot_access_customer_management(): void
    {
        $this->get(route('admin.customers.index'))
            ->assertRedirect(route('admin.login'));

        // Customer authenticated on the storefront "web" guard must be blocked from admin routes
        $customer = $this->createCustomer();
        $this->actingAs($customer, 'web')
            ->get(route('admin.customers.index'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($customer, 'web')
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));

        // Staff admin role is forbidden from managing customers
        $staff = $this->createAdmin(Admin::ROLE_STAFF);
        $this->actingAs($staff, 'admin')
            ->get(route('admin.customers.index'))
            ->assertForbidden();
    }

    public function test_authorized_admin_can_list_and_sort_customers(): void
    {
        $admin = $this->createAdmin(Admin::ROLE_MANAGER);

        $older = $this->createCustomer(['name' => 'Older Customer', 'created_at' => now()->subDays(10)]);
        $newer = $this->createCustomer(['name' => 'Newer Customer', 'created_at' => now()->subDay()]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.customers.index', ['sort' => 'latest']))
            ->assertOk()
            ->assertSeeInOrder([$newer->name, $older->name]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.customers.index', ['sort' => 'oldest']))
            ->assertOk()
            ->assertSeeInOrder([$older->name, $newer->name]);
    }

    public function test_admin_can_search_customers_by_name_email_phone_and_filter_by_status(): void
    {
        $admin = $this->createAdmin();

        $activeCustomer = $this->createCustomer([
            'name' => 'Aarav Patel',
            'email' => 'aarav@example.com',
            'phone' => '9988776655',
            'is_active' => true,
        ]);

        $inactiveCustomer = $this->createCustomer([
            'name' => 'Meera Nair',
            'email' => 'meera@example.com',
            'phone' => '9112233445',
            'is_active' => false,
        ]);

        // Search by phone
        $this->actingAs($admin, 'admin')
            ->get(route('admin.customers.index', ['search' => '9988776655']))
            ->assertOk()
            ->assertSee($activeCustomer->name)
            ->assertDontSee($inactiveCustomer->name);

        // Search by email
        $this->actingAs($admin, 'admin')
            ->get(route('admin.customers.index', ['search' => 'meera@example.com']))
            ->assertOk()
            ->assertSee($inactiveCustomer->name)
            ->assertDontSee($activeCustomer->name);

        // Filter by inactive status
        $this->actingAs($admin, 'admin')
            ->get(route('admin.customers.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee($inactiveCustomer->name)
            ->assertDontSee($activeCustomer->name);
    }

    public function test_customer_details_shows_addresses_totals_recent_orders_and_hides_password(): void
    {
        $admin = $this->createAdmin();
        $secretRawPassword = Str::random(20);
        $customer = $this->createCustomer([
            'name' => 'Rohan Verma',
            'email' => 'rohan@example.com',
            'password' => Hash::make($secretRawPassword),
        ]);

        CustomerAddress::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'recipient_name' => 'Rohan Verma',
            'phone' => '+91 9000011111',
            'address_line_1' => '42 Emerald Avenue',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'postal_code' => '560001',
            'is_default' => true,
        ]);

        $order = Order::query()->create([
            'order_number' => 'ORD-5001',
            'user_id' => $customer->id,
            'subtotal' => 420.00,
            'total_amount' => 445.00,
            'payment_method' => 'razorpay',
            'payment_status' => 'paid',
            'order_status' => Order::STATUS_DELIVERED,
            'shipping_address_snapshot' => ['city' => 'Bengaluru'],
            'ordered_at' => now(),
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_name' => 'Organic Apples',
            'sku' => 'FRU-APL-01',
            'unit_price' => 210.00,
            'quantity' => 2,
            'total_price' => 420.00,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.customers.show', $customer));

        $response->assertOk()
            ->assertSee('#'.$customer->id)
            ->assertSee('Rohan Verma')
            ->assertSee('42 Emerald Avenue')
            ->assertSee('445.00')
            ->assertSee('#ORD-5001')
            ->assertDontSee($customer->password);
    }

    public function test_customer_order_history_displays_orders_and_filters_by_status(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer();

        $deliveredOrder = Order::query()->create([
            'order_number' => 'ORD-6001',
            'user_id' => $customer->id,
            'subtotal' => 250.00,
            'total_amount' => 250.00,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'order_status' => Order::STATUS_DELIVERED,
            'shipping_address_snapshot' => ['city' => 'Mumbai'],
            'ordered_at' => now()->subDays(2),
        ]);

        OrderItem::query()->create([
            'order_id' => $deliveredOrder->id,
            'product_name' => 'Brown Bread',
            'sku' => 'BAK-BRD-01',
            'unit_price' => 50.00,
            'quantity' => 5,
            'total_price' => 250.00,
        ]);

        $pendingOrder = Order::query()->create([
            'order_number' => 'ORD-6002',
            'user_id' => $customer->id,
            'subtotal' => 120.00,
            'total_amount' => 120.00,
            'payment_method' => 'razorpay',
            'payment_status' => 'pending',
            'order_status' => Order::STATUS_PENDING,
            'shipping_address_snapshot' => ['city' => 'Mumbai'],
            'ordered_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.customers.orders', $customer))
            ->assertOk()
            ->assertSee('#ORD-6001')
            ->assertSee('Brown Bread')
            ->assertSee('#ORD-6002');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.customers.orders', [$customer, 'order_status' => Order::STATUS_DELIVERED]))
            ->assertOk()
            ->assertSee('#ORD-6001')
            ->assertDontSee('#ORD-6002');
    }

    public function test_admin_can_update_customer_and_toggle_activation_status(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer([
            'name' => 'Initial Name',
            'email' => 'initial@example.com',
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.customers.update', $customer), [
                'name' => 'Updated Name',
                'email' => 'updated@example.com',
                'phone' => '+91 9123456789',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.customers.show', $customer))
            ->assertSessionHas('success');

        $customer->refresh();
        $this->assertSame('Updated Name', $customer->name);
        $this->assertSame('updated@example.com', $customer->email);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.customers.toggle-status', $customer))
            ->assertSessionHas('success');

        $this->assertFalse($customer->fresh()->is_active);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.customers.toggle-status', $customer))
            ->assertSessionHas('success');

        $this->assertTrue($customer->fresh()->is_active);
    }
}
