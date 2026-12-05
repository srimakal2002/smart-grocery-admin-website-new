<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = Auth::guard('admin')->user();

        return $admin !== null && $admin->hasRole(['super_admin', 'manager']);
    }

    protected function prepareForValidation(): void
    {
        $name = trim((string) $this->input('name', ''));
        $rawSlug = trim((string) $this->input('slug', ''));
        $rawSku = trim((string) $this->input('sku', ''));

        $this->merge([
            'name' => $name,
            'slug' => Str::slug($rawSlug !== '' ? $rawSlug : $name),
            'sku' => strtoupper($rawSku),
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
            'discount_price' => $this->filled('discount_price') ? $this->input('discount_price') : null,
            'low_stock_threshold' => $this->filled('low_stock_threshold') ? $this->input('low_stock_threshold') : 10,
        ]);
    }

    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:200'],
            'slug' => [
                'required',
                'string',
                'max:220',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('products', 'slug')->ignore($product?->id),
            ],
            'sku' => [
                'required',
                'string',
                'max:100',
                Rule::unique('products', 'sku')->ignore($product?->id),
            ],
            'description' => ['nullable', 'string', 'max:10000'],
            'regular_price' => ['required', 'numeric', 'min:0.01', 'max:9999999.99'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'lt:regular_price'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'unit' => ['required', Rule::in(Product::UNITS)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'images' => ['nullable', 'array', 'max:6'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'primary_image_id' => ['nullable', 'integer'],
            'primary_image_index' => ['nullable', 'integer', 'min:0', 'max:5'],
        ];
    }

    public function messages(): array
    {
        return [
            'sku.unique' => 'This SKU is already assigned to another product.',
            'slug.unique' => 'This product slug is already in use by another product.',
            'slug.regex' => 'The slug may only contain lowercase letters, numbers, and single hyphens.',
            'discount_price.lt' => 'Discount price must be lower than the regular price.',
            'stock_quantity.min' => 'Stock quantity cannot be negative.',
            'images.max' => 'You can upload up to 6 images at a time.',
            'images.*.image' => 'Each uploaded file must be a valid image.',
            'images.*.mimes' => 'Product images must be JPG, JPEG, PNG, or WEBP files.',
            'images.*.max' => 'Each product image must not exceed 2 MB.',
        ];
    }
}
