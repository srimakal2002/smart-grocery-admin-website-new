<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentVerificationService;
use App\Services\WebsiteSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebsiteSettingsTest extends TestCase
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

    private function createCustomer(string $name = 'Aarav Patel'): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => Str::random(8).'@example.com',
            'phone' => '+91 9811223344',
            'password' => Hash::make(Str::random(16)),
            'is_active' => true,
        ]);
    }

    private function createProduct(float $price = 200.00, int $stock = 25): Product
    {
        $category = Category::query()->create([
            'name' => 'Daily Fresh '.Str::random(4),
            'slug' => 'daily-fresh-'.Str::lower(Str::random(6)),
            'status' => 'active',
        ]);

        return Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Organic Honey',
            'slug' => 'organic-honey-'.Str::lower(Str::random(6)),
            'sku' => 'HON-'.strtoupper(Str::random(6)),
            'regular_price' => $price,
            'stock_quantity' => $stock,
            'low_stock_threshold' => 5,
            'unit' => 'piece',
            'status' => 'active',
        ]);
    }

    public function test_guest_customer_and_staff_cannot_access_website_settings(): void
    {
        $this->get(route('admin.settings.index'))
            ->assertRedirect(route('admin.login'));

        $this->put(route('admin.settings.general.update'), ['site_name' => 'Hacked'])
            ->assertRedirect(route('admin.login'));

        $customer = $this->createCustomer();
        $this->actingAs($customer, 'web')
            ->get(route('admin.settings.index'))
            ->assertRedirect(route('admin.login'));

        $staff = $this->createAdmin(Admin::ROLE_STAFF);
        $this->actingAs($staff, 'admin')
            ->get(route('admin.settings.index'))
            ->assertForbidden();

        $this->actingAs($staff, 'admin')
            ->put(route('admin.settings.delivery.update'), ['delivery_charge' => 0])
            ->assertForbidden();
    }

    public function test_admin_can_update_general_settings_and_upload_logo_and_favicon(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin(Admin::ROLE_MANAGER);

        $logo = UploadedFile::fake()->image('brand-logo.png', 240, 80);
        $favicon = UploadedFile::fake()->image('favicon.png', 32, 32);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.general.update'), [
                'site_name' => 'GreenLeaf Organic Market',
                'site_tagline' => 'Farm fresh groceries in 30 minutes',
                'site_description' => 'Certified organic produce and daily pantry staples.',
                'contact_email' => 'hello@greenleaf.test',
                'phone_number' => '+91 9000011111',
                'whatsapp_number' => '+91 9000022222',
                'address' => '77 Garden Avenue, Bengaluru',
                'copyright_text' => 'GreenLeaf Organic Market Pvt Ltd.',
                'site_logo' => $logo,
                'site_favicon' => $favicon,
            ])
            ->assertRedirect(route('admin.settings.index', ['section' => 'general']))
            ->assertSessionHas('success');

        $settings = app(WebsiteSettingsService::class)->getPublicSettings();
        $this->assertSame('GreenLeaf Organic Market', $settings['site_name']);
        $this->assertNotEmpty($settings['site_logo']);
        $this->assertNotEmpty($settings['site_favicon']);
        Storage::disk('public')->assertExists($settings['site_logo']);
        Storage::disk('public')->assertExists($settings['site_favicon']);

        // Storefront renders updated header branding, logo, favicon, and footer contact info
        $this->get(route('store.cart.index'))
            ->assertOk()
            ->assertSee('GreenLeaf Organic Market')
            ->assertSee('Farm fresh groceries in 30 minutes')
            ->assertSee('hello@greenleaf.test')
            ->assertSee('+91 9000011111')
            ->assertSee('GreenLeaf Organic Market Pvt Ltd.')
            ->assertSee($settings['site_logo_url'])
            ->assertSee($settings['site_favicon_url']);
    }

    public function test_admin_can_update_store_information_and_social_links(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.store.update'), [
                'store_name' => 'GreenLeaf Flagship Hub',
                'store_email' => 'hub@greenleaf.test',
                'store_phone' => '+91 9988776655',
                'store_address' => '45 Orchard Street',
                'store_city' => 'Pune',
                'store_state' => 'Maharashtra',
                'store_country' => 'India',
                'store_pincode' => '411001',
            ])
            ->assertRedirect(route('admin.settings.index', ['section' => 'store']))
            ->assertSessionHas('success');

        // Reject invalid URL in social media settings
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.social.update'), [
                'facebook_url' => 'not-a-valid-url',
            ])
            ->assertSessionHasErrors('facebook_url');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.social.update'), [
                'facebook_url' => 'https://facebook.com/greenleaf',
                'instagram_url' => 'https://instagram.com/greenleaf',
                'youtube_url' => 'https://youtube.com/@greenleaf',
                'whatsapp_url' => 'https://wa.me/919988776655',
            ])
            ->assertRedirect(route('admin.settings.index', ['section' => 'social']))
            ->assertSessionHas('success');

        $this->get(route('store.cart.index'))
            ->assertOk()
            ->assertSee('45 Orchard Street')
            ->assertSee('Pune')
            ->assertSee('411001')
            ->assertSee('https://facebook.com/greenleaf')
            ->assertSee('https://instagram.com/greenleaf')
            ->assertSee('https://youtube.com/@greenleaf')
            ->assertSee('https://wa.me/919988776655');
    }

    public function test_delivery_settings_control_fees_free_delivery_minimum_order_and_availability(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer();
        $product = $this->createProduct(200.00, 30);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.delivery.update'), [
                'delivery_enabled' => 1,
                'delivery_charge' => 40.00,
                'free_delivery_min_amount' => 500.00,
                'min_order_amount' => 300.00,
                'estimated_delivery_time' => '25 - 35 mins',
                'currency_symbol' => '₹',
            ])
            ->assertSessionHas('success');

        // 1 item = 200.00 -> below minimum order amount (300.00) -> checkout blocked
        $this->actingAs($customer, 'web')
            ->post(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($customer, 'web')
            ->get(route('store.cart.index'))
            ->assertOk()
            ->assertSee('25 - 35 mins')
            ->assertSee('300.00');

        $this->actingAs($customer, 'web')
            ->get(route('store.checkout.index'))
            ->assertRedirect(route('store.cart.index'))
            ->assertSessionHas('error');

        // 2 items = 400.00 -> meets min order (300), below free delivery (500) -> delivery charge 40 applies
        $this->actingAs($customer, 'web')
            ->post(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($customer, 'web')
            ->get(route('store.checkout.index'))
            ->assertOk()
            ->assertSee('440.00');

        // 3 items = 600.00 -> qualifies for free delivery (>= 500) -> delivery charge 0
        $this->actingAs($customer, 'web')
            ->post(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($customer, 'web')
            ->get(route('store.checkout.index'))
            ->assertOk()
            ->assertSee('FREE')
            ->assertSee('600.00');

        // Disable delivery -> checkout blocked server-side
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.delivery.update'), [
                'delivery_enabled' => 0,
                'delivery_charge' => 40.00,
                'free_delivery_min_amount' => 500.00,
                'min_order_amount' => 300.00,
                'currency_symbol' => '₹',
            ]);

        $this->actingAs($customer, 'web')
            ->post(route('store.checkout.store'), [
                'recipient_name' => 'Aarav Patel',
                'phone' => '+91 9811223344',
                'address_line_1' => '10 Green Rd',
                'city' => 'Pune',
                'state' => 'MH',
                'postal_code' => '411001',
                'payment_method' => 'cod',
            ])
            ->assertRedirect(route('store.cart.index'))
            ->assertSessionHas('error');
    }

    public function test_payment_settings_securely_encrypt_credentials_and_enforce_enabled_methods(): void
    {
        config()->set('services.razorpay.key_id', null);
        config()->set('services.razorpay.key_secret', null);

        $admin = $this->createAdmin();
        $customer = $this->createCustomer();
        $product = $this->createProduct(300.00, 20);

        $secretKeyId = 'rzp_test_key_'.Str::random(10);
        $secretKeyVal = 'rzp_super_secret_'.Str::random(16);

        // Enable Razorpay only, disable COD, store encrypted keys
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.payment.update'), [
                'cod_enabled' => 0,
                'razorpay_enabled' => 1,
                'razorpay_key_id' => $secretKeyId,
                'razorpay_key_secret' => $secretKeyVal,
            ])
            ->assertRedirect(route('admin.settings.index', ['section' => 'payment']))
            ->assertSessionHas('success');

        // Plaintext secret must NEVER appear in DB, public settings cache, admin HTML, or storefront HTML
        $rawStoredSecret = Setting::query()->where('key', 'razorpay_key_secret_encrypted')->value('value');
        $this->assertNotNull($rawStoredSecret);
        $this->assertNotSame($secretKeyVal, $rawStoredSecret);
        $this->assertStringNotContainsString($secretKeyVal, (string) $rawStoredSecret);

        $publicSettings = app(WebsiteSettingsService::class)->getPublicSettings();
        $this->assertArrayNotHasKey('razorpay_key_id', $publicSettings);
        $this->assertArrayNotHasKey('razorpay_key_secret', $publicSettings);
        $this->assertArrayNotHasKey('razorpay_key_secret_encrypted', $publicSettings);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.settings.index', ['section' => 'payment']))
            ->assertOk()
            ->assertDontSee($secretKeyVal)
            ->assertDontSee($secretKeyId)
            ->assertSee('Configured');

        // Server-side Razorpay signature verification works with encrypted DB secret
        $order = app(OrderService::class)->placeOrder(
            $customer,
            [['product_id' => $product->id, 'quantity' => 1]],
            ['address_line_1' => '22 Hill Park', 'city' => 'Mumbai'],
            'razorpay'
        );
        $sig = hash_hmac('sha256', 'order_sec_1|pay_sec_2', $secretKeyVal);
        $payment = app(PaymentVerificationService::class)->verifyRazorpayPayment($order, 'order_sec_1', 'pay_sec_2', $sig);
        $this->assertSame('paid', $payment->status);

        // Checkout hides disabled COD and rejects tampered COD submission
        $this->actingAs($customer, 'web')
            ->post(route('store.cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($customer, 'web')
            ->get(route('store.checkout.index'))
            ->assertOk()
            ->assertDontSee($secretKeyVal)
            ->assertDontSee($secretKeyId)
            ->assertDontSee('Cash on Delivery')
            ->assertSee('Razorpay Online');

        $this->actingAs($customer, 'web')
            ->post(route('store.checkout.store'), [
                'recipient_name' => 'Aarav Patel',
                'phone' => '+91 9811223344',
                'address_line_1' => '10 Green Rd',
                'city' => 'Pune',
                'state' => 'MH',
                'postal_code' => '411001',
                'payment_method' => 'cod',
            ])
            ->assertSessionHasErrors('payment_method');
    }

    public function test_admin_can_update_seo_settings_with_og_image_and_render_meta_tags(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $ogImage = UploadedFile::fake()->image('og-share.jpg', 1200, 630);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.seo.update'), [
                'meta_title' => 'FreshMart Organic Supermarket',
                'meta_description' => 'Shop organic produce and farm dairy online.',
                'meta_keywords' => 'organic grocery, fresh fruits, vegetables',
                'website_url' => 'https://freshmart.example.com',
                'og_image' => $ogImage,
            ])
            ->assertRedirect(route('admin.settings.index', ['section' => 'seo']))
            ->assertSessionHas('success');

        $settings = app(WebsiteSettingsService::class)->getPublicSettings();
        Storage::disk('public')->assertExists($settings['og_image']);

        $this->get(route('store.cart.index'))
            ->assertOk()
            ->assertSee('FreshMart Organic Supermarket')
            ->assertSee('Shop organic produce and farm dairy online.')
            ->assertSee('organic grocery, fresh fruits, vegetables')
            ->assertSee('https://freshmart.example.com')
            ->assertSee($settings['og_image_url']);
    }
}
