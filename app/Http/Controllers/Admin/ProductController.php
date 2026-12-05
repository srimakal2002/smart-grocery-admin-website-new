<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Requests\Admin\UpdateProductStockRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id', '');
        $stockStatus = (string) $request->query('stock_status', 'all');
        $status = (string) $request->query('status', 'all');
        $sort = (string) $request->query('sort', 'latest');

        $query = Product::query()
            ->with(['category', 'primaryImage'])
            ->withCount('orderItems');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($categoryId !== '' && is_numeric($categoryId)) {
            $query->where('category_id', (int) $categoryId);
        }

        match ($stockStatus) {
            'in_stock' => $query->inStock(),
            'low_stock' => $query->lowStockOnly(),
            'out_of_stock' => $query->outOfStock(),
            default => null,
        };

        if (in_array($status, ['active', 'inactive'], true)) {
            $query->where('status', $status);
        }

        match ($sort) {
            'price_asc' => $query->orderByRaw('COALESCE(discount_price, regular_price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(discount_price, regular_price) DESC'),
            'stock_asc' => $query->orderBy('stock_quantity'),
            default => $query->latest(),
        };

        $products = $query->paginate(10)->withQueryString();
        $categories = Category::query()->orderBy('name')->get(['id', 'name', 'status']);
        $currencySymbol = (string) Setting::getValue('currency_symbol', '₹');

        $stats = [
            'total' => Product::query()->count(),
            'active' => Product::query()->where('status', 'active')->count(),
            'lowStock' => Product::query()->lowStockOnly()->count(),
            'outOfStock' => Product::query()->outOfStock()->count(),
        ];

        return view('admin.products.index', [
            'products' => $products,
            'categories' => $categories,
            'currencySymbol' => $currencySymbol,
            'stats' => $stats,
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId,
                'stock_status' => $stockStatus,
                'status' => $status,
                'sort' => $sort,
            ],
        ]);
    }

    public function create(): View
    {
        $categories = Category::query()->orderBy('name')->get();

        return view('admin.products.create', [
            'categories' => $categories,
            'units' => Product::UNITS,
            'currencySymbol' => (string) Setting::getValue('currency_symbol', '₹'),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $uploadedPaths = [];

        try {
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $imageFile) {
                    $uploadedPaths[] = $imageFile->store('products', 'public');
                }
            }

            $primaryIndex = (int) ($validated['primary_image_index'] ?? 0);
            if ($primaryIndex < 0 || $primaryIndex >= count($uploadedPaths)) {
                $primaryIndex = 0;
            }

            DB::transaction(function () use ($validated, $uploadedPaths, $primaryIndex) {
                $product = Product::query()->create([
                    'category_id' => $validated['category_id'],
                    'name' => $validated['name'],
                    'slug' => $validated['slug'],
                    'sku' => $validated['sku'],
                    'description' => $validated['description'] ?? null,
                    'regular_price' => $validated['regular_price'],
                    'discount_price' => $validated['discount_price'] ?? null,
                    'stock_quantity' => $validated['stock_quantity'],
                    'low_stock_threshold' => $validated['low_stock_threshold'],
                    'unit' => $validated['unit'],
                    'status' => $validated['status'],
                ]);

                foreach ($uploadedPaths as $index => $path) {
                    $product->images()->create([
                        'image_path' => $path,
                        'is_primary' => $index === $primaryIndex,
                        'sort_order' => $index,
                    ]);
                }
            });

            return redirect()->route('admin.products.index')
                ->with('success', 'Product created successfully.');
        } catch (Throwable $e) {
            foreach ($uploadedPaths as $path) {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }

            return back()
                ->withInput()
                ->with('error', 'Failed to create product. Please check your inputs and try again.');
        }
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'images'])->loadCount('orderItems');

        return view('admin.products.show', [
            'product' => $product,
            'currencySymbol' => (string) Setting::getValue('currency_symbol', '₹'),
        ]);
    }

    public function edit(Product $product): View
    {
        $product->load('images');
        $categories = Category::query()->orderBy('name')->get();

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => $categories,
            'units' => Product::UNITS,
            'currencySymbol' => (string) Setting::getValue('currency_symbol', '₹'),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();
        $uploadedPaths = [];

        try {
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $imageFile) {
                    $uploadedPaths[] = $imageFile->store('products', 'public');
                }
            }

            DB::transaction(function () use ($product, $validated, $uploadedPaths) {
                $product->update([
                    'category_id' => $validated['category_id'],
                    'name' => $validated['name'],
                    'slug' => $validated['slug'],
                    'sku' => $validated['sku'],
                    'description' => $validated['description'] ?? null,
                    'regular_price' => $validated['regular_price'],
                    'discount_price' => $validated['discount_price'] ?? null,
                    'stock_quantity' => $validated['stock_quantity'],
                    'low_stock_threshold' => $validated['low_stock_threshold'],
                    'unit' => $validated['unit'],
                    'status' => $validated['status'],
                ]);

                $existingMaxSort = (int) ($product->images()->max('sort_order') ?? -1);
                $hasExistingImages = $product->images()->exists();
                $primaryImageId = isset($validated['primary_image_id']) ? (int) $validated['primary_image_id'] : null;

                $newlyCreatedImages = [];
                foreach ($uploadedPaths as $offset => $path) {
                    $newlyCreatedImages[] = $product->images()->create([
                        'image_path' => $path,
                        'is_primary' => false,
                        'sort_order' => $existingMaxSort + 1 + $offset,
                    ]);
                }

                if ($primaryImageId !== null && $product->images()->where('id', $primaryImageId)->exists()) {
                    $product->images()->update(['is_primary' => false]);
                    $product->images()->where('id', $primaryImageId)->update(['is_primary' => true]);
                } elseif (! $hasExistingImages && ! empty($newlyCreatedImages)) {
                    $primaryIndex = (int) ($validated['primary_image_index'] ?? 0);
                    $chosen = $newlyCreatedImages[$primaryIndex] ?? $newlyCreatedImages[0];
                    $chosen->update(['is_primary' => true]);
                } elseif (! empty($newlyCreatedImages) && isset($validated['primary_image_index'])) {
                    $primaryIndex = (int) $validated['primary_image_index'];
                    if (isset($newlyCreatedImages[$primaryIndex])) {
                        $product->images()->update(['is_primary' => false]);
                        $newlyCreatedImages[$primaryIndex]->update(['is_primary' => true]);
                    }
                }
            });

            return redirect()->route('admin.products.edit', $product)
                ->with('success', 'Product updated successfully.');
        } catch (Throwable $e) {
            foreach ($uploadedPaths as $path) {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }

            return back()
                ->withInput()
                ->with('error', 'Failed to update product. Please try again.');
        }
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orderItems()->exists()) {
            return redirect()->route('admin.products.index')
                ->with('error', "Cannot delete \"{$product->name}\" because it is linked to existing orders. You can deactivate it instead.");
        }

        $imagePaths = $product->images()->pluck('image_path')->all();

        try {
            DB::transaction(function () use ($product) {
                $product->delete();
            });

            foreach ($imagePaths as $path) {
                if ($path && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }

            return redirect()->route('admin.products.index')
                ->with('success', 'Product deleted successfully.');
        } catch (Throwable $e) {
            return redirect()->route('admin.products.index')
                ->with('error', 'Unable to delete product. Please try again.');
        }
    }

    public function toggleStatus(Product $product): RedirectResponse
    {
        $newStatus = $product->status === 'active' ? 'inactive' : 'active';
        $product->update(['status' => $newStatus]);

        $label = $newStatus === 'active' ? 'activated' : 'deactivated';

        return back()->with('success', "Product \"{$product->name}\" has been {$label}.");
    }

    public function updateStock(UpdateProductStockRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($product, $validated) {
            $payload = ['stock_quantity' => $validated['stock_quantity']];

            if (array_key_exists('low_stock_threshold', $validated) && $validated['low_stock_threshold'] !== null) {
                $payload['low_stock_threshold'] = $validated['low_stock_threshold'];
            }

            $product->update($payload);
        });

        return back()->with('success', "Stock updated for \"{$product->name}\" ({$validated['stock_quantity']} {$product->unit}).");
    }

    public function setPrimaryImage(Product $product, ProductImage $image): RedirectResponse
    {
        if ($image->product_id !== $product->id) {
            abort(404);
        }

        DB::transaction(function () use ($product, $image) {
            $product->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return back()->with('success', 'Primary product image updated.');
    }

    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        if ($image->product_id !== $product->id) {
            abort(404);
        }

        $wasPrimary = (bool) $image->is_primary;
        $imagePath = $image->image_path;

        DB::transaction(function () use ($product, $image, $wasPrimary) {
            $image->delete();

            if ($wasPrimary) {
                $nextImage = $product->images()->orderBy('sort_order')->first();
                $nextImage?->update(['is_primary' => true]);
            }
        });

        if ($imagePath && Storage::disk('public')->exists($imagePath)) {
            Storage::disk('public')->delete($imagePath);
        }

        return back()->with('success', 'Product image deleted.');
    }
}
