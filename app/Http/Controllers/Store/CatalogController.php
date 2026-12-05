<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\WebsiteSettingsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request, WebsiteSettingsService $settingsService): View
    {
        $search = trim((string) $request->query('search', ''));
        $categorySlug = trim((string) $request->query('category', ''));
        $stockFilter = (string) $request->query('stock', 'all');
        $sort = (string) $request->query('sort', 'latest');

        $categories = Category::query()
            ->active()
            ->withCount(['products' => fn ($q) => $q->active()])
            ->orderBy('name')
            ->get();

        $activeCategory = $categorySlug !== ''
            ? $categories->firstWhere('slug', $categorySlug)
            : null;

        $productsQuery = Product::query()
            ->availableInStorefront()
            ->with(['category', 'primaryImage']);

        if ($search !== '') {
            $productsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($activeCategory) {
            $productsQuery->where('category_id', $activeCategory->id);
        } elseif ($categorySlug !== '') {
            // Requested category is inactive or nonexistent -> return empty catalog rather than leaking products
            $productsQuery->whereRaw('1 = 0');
        }

        if ($stockFilter === 'in_stock') {
            $productsQuery->where('stock_quantity', '>', 0);
        }

        match ($sort) {
            'price_asc' => $productsQuery->orderByRaw('COALESCE(discount_price, regular_price) ASC'),
            'price_desc' => $productsQuery->orderByRaw('COALESCE(discount_price, regular_price) DESC'),
            'name_asc' => $productsQuery->orderBy('name'),
            default => $productsQuery->latest(),
        };

        $products = $productsQuery->paginate(12)->withQueryString();

        return view('store.catalog.index', [
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'products' => $products,
            'currencySymbol' => (string) $settingsService->get('currency_symbol', '₹'),
            'filters' => [
                'search' => $search,
                'category' => $categorySlug,
                'stock' => $stockFilter,
                'sort' => $sort,
            ],
        ]);
    }

    public function show(Product $product, WebsiteSettingsService $settingsService): View
    {
        if ($product->status !== 'active' || $product->category?->status !== 'active') {
            abort(404);
        }

        $product->load(['category', 'images', 'primaryImage']);

        $relatedProducts = Product::query()
            ->availableInStorefront()
            ->with(['category', 'primaryImage'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->latest()
            ->limit(4)
            ->get();

        return view('store.catalog.show', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'currencySymbol' => (string) $settingsService->get('currency_symbol', '₹'),
        ]);
    }
}
