<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');

        $query = Category::query()->withCount('products');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (in_array($status, ['active', 'inactive'], true)) {
            $query->where('status', $status);
        }

        $categories = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total' => Category::query()->count(),
            'active' => Category::query()->where('status', 'active')->count(),
            'inactive' => Category::query()->where('status', 'inactive')->count(),
        ];

        return view('admin.categories.index', [
            'categories' => $categories,
            'search' => $search,
            'status' => $status,
            'stats' => $stats,
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.create');
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $uploadedPath = null;

        try {
            if ($request->hasFile('image')) {
                $uploadedPath = $request->file('image')->store('categories', 'public');
            }

            DB::transaction(function () use ($validated, $uploadedPath) {
                Category::query()->create([
                    'name' => $validated['name'],
                    'slug' => $validated['slug'],
                    'description' => $validated['description'] ?? null,
                    'image' => $uploadedPath,
                    'status' => $validated['status'],
                ]);
            });

            return redirect()->route('admin.categories.index')
                ->with('success', 'Category created successfully.');
        } catch (Throwable $e) {
            if ($uploadedPath && Storage::disk('public')->exists($uploadedPath)) {
                Storage::disk('public')->delete($uploadedPath);
            }

            return back()
                ->withInput()
                ->with('error', 'Failed to create category. Please try again.');
        }
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', [
            'category' => $category,
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $validated = $request->validated();
        $newImagePath = null;
        $oldImagePath = $category->image;
        $shouldDeleteOldImage = false;

        try {
            if ($request->hasFile('image')) {
                $newImagePath = $request->file('image')->store('categories', 'public');
                $shouldDeleteOldImage = ! empty($oldImagePath);
            } elseif ($request->boolean('remove_image') && ! empty($oldImagePath)) {
                $shouldDeleteOldImage = true;
            }

            DB::transaction(function () use ($category, $validated, $newImagePath, $request) {
                $imagePath = $category->image;

                if ($newImagePath !== null) {
                    $imagePath = $newImagePath;
                } elseif ($request->boolean('remove_image')) {
                    $imagePath = null;
                }

                $category->update([
                    'name' => $validated['name'],
                    'slug' => $validated['slug'],
                    'description' => $validated['description'] ?? null,
                    'image' => $imagePath,
                    'status' => $validated['status'],
                ]);
            });

            if ($shouldDeleteOldImage && $oldImagePath && Storage::disk('public')->exists($oldImagePath)) {
                Storage::disk('public')->delete($oldImagePath);
            }

            return redirect()->route('admin.categories.index')
                ->with('success', 'Category updated successfully.');
        } catch (Throwable $e) {
            if ($newImagePath && Storage::disk('public')->exists($newImagePath)) {
                Storage::disk('public')->delete($newImagePath);
            }

            return back()
                ->withInput()
                ->with('error', 'Failed to update category. Please try again.');
        }
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            $count = $category->products()->count();

            return redirect()->route('admin.categories.index')
                ->with('error', "Cannot delete \"{$category->name}\" because it has {$count} linked product(s).");
        }

        $imagePath = $category->image;

        try {
            DB::transaction(function () use ($category) {
                $category->delete();
            });

            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }

            return redirect()->route('admin.categories.index')
                ->with('success', 'Category deleted successfully.');
        } catch (Throwable $e) {
            return redirect()->route('admin.categories.index')
                ->with('error', 'Unable to delete category. Please try again.');
        }
    }
}
