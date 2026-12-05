<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $role = Admin::ROLE_SUPER_ADMIN): Admin
    {
        return Admin::query()->create([
            'name' => 'Test '.ucfirst($role),
            'email' => Str::random(8).'@freshmart.local',
            'password' => Hash::make(Str::random(16)),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function createCategory(string $name = 'Fresh Produce'): Category
    {
        return Category::query()->create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::random(4),
            'status' => 'active',
        ]);
    }

    public function test_guest_and_staff_cannot_manage_products(): void
    {
        $this->get(route('admin.products.index'))
            ->assertRedirect(route('admin.login'));

        $staff = $this->createAdmin(Admin::ROLE_STAFF);
        $this->actingAs($staff, 'admin')
            ->get(route('admin.products.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_product_with_multiple_images_and_category_relation(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin(Admin::ROLE_MANAGER);
        $category = $this->createCategory('Fruits');

        $images = [
            UploadedFile::fake()->image('mango1.jpg', 500, 500),
            UploadedFile::fake()->image('mango2.png', 500, 500),
        ];

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Alphonso Mangoes',
                'slug' => '',
                'sku' => 'FRU-MNG-01',
                'description' => 'Sweet seasonal mangoes',
                'regular_price' => 350.00,
                'discount_price' => 299.00,
                'stock_quantity' => 45,
                'low_stock_threshold' => 10,
                'unit' => 'kg',
                'status' => 'active',
                'images' => $images,
                'primary_image_index' => 1,
            ]);

        $response->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success');

        $product = Product::query()->where('sku', 'FRU-MNG-01')->first();
        $this->assertNotNull($product);
        $this->assertSame($category->id, $product->category->id);
        $this->assertCount(2, $product->images);

        $primary = $product->images()->where('is_primary', true)->first();
        $this->assertNotNull($primary);
        $this->assertSame(1, $primary->sort_order);

        foreach ($product->images as $img) {
            Storage::disk('public')->assertExists($img->image_path);
        }
    }

    public function test_duplicate_sku_and_invalid_category_are_rejected(): void
    {
        $admin = $this->createAdmin();
        $category = $this->createCategory('Vegetables');

        Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Organic Spinach',
            'slug' => 'organic-spinach',
            'sku' => 'VEG-SPN-01',
            'regular_price' => 40.00,
            'stock_quantity' => 20,
            'unit' => 'packet',
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Baby Spinach',
                'slug' => 'baby-spinach',
                'sku' => 'veg-spn-01',
                'regular_price' => 50.00,
                'stock_quantity' => 15,
                'unit' => 'packet',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('sku');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.products.store'), [
                'category_id' => 999999,
                'name' => 'Orphan Product',
                'slug' => 'orphan-product',
                'sku' => 'ORP-001',
                'regular_price' => 50.00,
                'stock_quantity' => 10,
                'unit' => 'piece',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('category_id');
    }

    public function test_negative_stock_is_rejected_and_stock_update_works(): void
    {
        $admin = $this->createAdmin();
        $category = $this->createCategory('Dairy');

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Farm Fresh Milk',
            'slug' => 'farm-fresh-milk',
            'sku' => 'DRY-MLK-01',
            'regular_price' => 65.00,
            'stock_quantity' => 30,
            'low_stock_threshold' => 10,
            'unit' => 'litre',
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.products.update-stock', $product), [
                'stock_quantity' => -5,
            ])
            ->assertSessionHasErrors('stock_quantity');

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.products.update-stock', $product), [
                'stock_quantity' => 5,
                'low_stock_threshold' => 10,
            ])
            ->assertSessionHas('success');

        $product->refresh();
        $this->assertSame(5, $product->stock_quantity);
        $this->assertSame('low_stock', $product->stock_status);
    }

    public function test_admin_can_update_product_set_primary_and_delete_individual_image(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $category = $this->createCategory('Grains');

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Basmati Rice',
            'slug' => 'basmati-rice',
            'sku' => 'GRN-RIC-01',
            'regular_price' => 180.00,
            'stock_quantity' => 50,
            'unit' => 'kg',
            'status' => 'active',
        ]);

        $img1Path = UploadedFile::fake()->image('rice1.jpg')->store('products', 'public');
        $img2Path = UploadedFile::fake()->image('rice2.jpg')->store('products', 'public');

        $img1 = ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => $img1Path,
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $img2 = ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => $img2Path,
            'is_primary' => false,
            'sort_order' => 1,
        ]);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.products.update', $product), [
                'category_id' => $category->id,
                'name' => 'Aged Basmati Rice',
                'slug' => 'basmati-rice',
                'sku' => 'GRN-RIC-01',
                'regular_price' => 210.00,
                'discount_price' => 195.00,
                'stock_quantity' => 40,
                'low_stock_threshold' => 8,
                'unit' => 'kg',
                'status' => 'active',
            ])
            ->assertSessionHas('success');

        $this->assertSame('Aged Basmati Rice', $product->fresh()->name);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.products.images.primary', [$product, $img2]))
            ->assertSessionHas('success');

        $this->assertFalse($img1->fresh()->is_primary);
        $this->assertTrue($img2->fresh()->is_primary);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.products.images.destroy', [$product, $img2]))
            ->assertSessionHas('success');

        Storage::disk('public')->assertMissing($img2Path);
        $this->assertTrue($img1->fresh()->is_primary);
    }

    public function test_admin_can_delete_unlinked_product_and_cannot_delete_ordered_product(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $category = $this->createCategory('Snacks');

        $unlinked = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Roasted Almonds',
            'slug' => 'roasted-almonds',
            'sku' => 'SNK-ALM-01',
            'regular_price' => 450.00,
            'stock_quantity' => 12,
            'unit' => 'gram',
            'status' => 'active',
        ]);

        $imgPath = UploadedFile::fake()->image('almonds.jpg')->store('products', 'public');
        $unlinked->images()->create([
            'image_path' => $imgPath,
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.products.destroy', $unlinked))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('products', ['id' => $unlinked->id]);
        Storage::disk('public')->assertMissing($imgPath);

        // Product linked to an existing order must not be deleted
        $customer = User::query()->create([
            'name' => 'John Shopper',
            'email' => 'john@example.com',
            'password' => Hash::make(Str::random(16)),
        ]);

        $orderedProduct = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Cashew Nuts',
            'slug' => 'cashew-nuts',
            'sku' => 'SNK-CSH-01',
            'regular_price' => 520.00,
            'stock_quantity' => 15,
            'unit' => 'gram',
            'status' => 'active',
        ]);

        $order = Order::query()->create([
            'order_number' => 'ORD-1001',
            'user_id' => $customer->id,
            'subtotal' => 520.00,
            'total_amount' => 520.00,
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'order_status' => Order::STATUS_PENDING,
            'shipping_address_snapshot' => ['city' => 'Green Valley'],
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $orderedProduct->id,
            'product_name' => $orderedProduct->name,
            'sku' => $orderedProduct->sku,
            'unit_price' => 520.00,
            'quantity' => 1,
            'total_price' => 520.00,
        ]);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.products.destroy', $orderedProduct))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $orderedProduct->id]);
    }
}
