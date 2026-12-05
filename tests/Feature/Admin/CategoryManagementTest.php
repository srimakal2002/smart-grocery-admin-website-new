<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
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

    public function test_guest_cannot_access_category_management(): void
    {
        $this->get(route('admin.categories.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_staff_role_is_forbidden_from_managing_categories(): void
    {
        $staff = $this->createAdmin(Admin::ROLE_STAFF);

        $this->actingAs($staff, 'admin')
            ->get(route('admin.categories.index'))
            ->assertForbidden();
    }

    public function test_authorized_admin_can_list_search_and_paginate_categories(): void
    {
        $admin = $this->createAdmin(Admin::ROLE_MANAGER);

        Category::query()->create([
            'name' => 'Organic Vegetables',
            'slug' => 'organic-vegetables',
            'description' => 'Fresh farm greens',
            'status' => 'active',
        ]);

        Category::query()->create([
            'name' => 'Dairy & Eggs',
            'slug' => 'dairy-eggs',
            'description' => 'Milk and cheese',
            'status' => 'inactive',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.categories.index', ['search' => 'Organic', 'status' => 'active']))
            ->assertOk()
            ->assertSee('Organic Vegetables')
            ->assertDontSee('Dairy &amp; Eggs', false);
    }

    public function test_admin_can_create_category_with_image_and_auto_slug(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        $file = UploadedFile::fake()->image('fruits.jpg', 400, 400);

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.categories.store'), [
                'name' => 'Fresh Fruits',
                'slug' => '',
                'description' => 'Seasonal organic fruits',
                'status' => 'active',
                'image' => $file,
            ]);

        $response->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $category = Category::query()->where('slug', 'fresh-fruits')->first();
        $this->assertNotNull($category);
        $this->assertNotNull($category->image);
        Storage::disk('public')->assertExists($category->image);
    }

    public function test_duplicate_category_slug_is_rejected(): void
    {
        $admin = $this->createAdmin();

        Category::query()->create([
            'name' => 'Fresh Fruits',
            'slug' => 'fresh-fruits',
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.categories.store'), [
                'name' => 'Fresh Fruits Duplicate',
                'slug' => 'fresh-fruits',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('slug');
    }

    public function test_admin_can_update_category_and_replace_image(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        $oldPath = UploadedFile::fake()->image('old.png')->store('categories', 'public');
        $category = Category::query()->create([
            'name' => 'Bakery',
            'slug' => 'bakery',
            'description' => 'Fresh bread',
            'image' => $oldPath,
            'status' => 'active',
        ]);

        $newFile = UploadedFile::fake()->image('new.webp', 300, 300);

        $response = $this->actingAs($admin, 'admin')
            ->put(route('admin.categories.update', $category), [
                'name' => 'Artisan Bakery',
                'slug' => 'bakery',
                'description' => 'Sourdough and pastries',
                'status' => 'inactive',
                'image' => $newFile,
            ]);

        $response->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $category->refresh();
        $this->assertSame('Artisan Bakery', $category->name);
        $this->assertSame('inactive', $category->status);
        $this->assertNotSame($oldPath, $category->image);

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($category->image);
    }

    public function test_admin_can_delete_unused_category_and_its_image(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        $imagePath = UploadedFile::fake()->image('snacks.jpg')->store('categories', 'public');
        $category = Category::query()->create([
            'name' => 'Snacks',
            'slug' => 'snacks',
            'image' => $imagePath,
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        Storage::disk('public')->assertMissing($imagePath);
    }

    public function test_category_with_linked_products_cannot_be_deleted(): void
    {
        $admin = $this->createAdmin();

        $category = Category::query()->create([
            'name' => 'Beverages',
            'slug' => 'beverages',
            'status' => 'active',
        ]);

        Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Green Tea',
            'slug' => 'green-tea',
            'sku' => 'BEV-001',
            'regular_price' => 150.00,
            'stock_quantity' => 25,
            'unit' => 'pack',
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}
