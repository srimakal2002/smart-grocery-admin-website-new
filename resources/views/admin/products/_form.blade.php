@php
    $isEdit = isset($product);
    $currentStatus = old('status', $product->status ?? 'active');
    $currentCategory = old('category_id', $product->category_id ?? '');
    $currentUnit = old('unit', $product->unit ?? 'kg');
    $hasExistingImages = $isEdit && $product->images->isNotEmpty();
@endphp

<div class="row g-4">
    <div class="col-12 col-lg-8">
        <div class="card card-clean p-4 mb-4">
            <h6 class="fw-bold mb-3 pb-2 border-bottom">Basic Product Information</h6>

            <div class="row g-3">
                <div class="col-12">
                    <label for="name" class="form-label small fw-semibold">
                        Product Name <span class="text-danger">*</span>
                    </label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $product->name ?? '') }}"
                        data-slug-source="#slug"
                        class="form-control @error('name') is-invalid @enderror"
                        placeholder="e.g. Organic Alphonso Mangoes"
                        required
                        maxlength="200"
                    >
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="slug" class="form-label small fw-semibold">
                        Slug <span class="text-danger">*</span>
                    </label>
                    <input
                        type="text"
                        id="slug"
                        name="slug"
                        value="{{ old('slug', $product->slug ?? '') }}"
                        class="form-control @error('slug') is-invalid @enderror"
                        placeholder="organic-alphonso-mangoes"
                        maxlength="220"
                    >
                    @error('slug')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="sku" class="form-label small fw-semibold">
                        SKU <span class="text-danger">*</span>
                    </label>
                    <input
                        type="text"
                        id="sku"
                        name="sku"
                        value="{{ old('sku', $product->sku ?? '') }}"
                        class="form-control text-uppercase @error('sku') is-invalid @enderror"
                        placeholder="e.g. FRU-MNG-001"
                        required
                        maxlength="100"
                    >
                    @error('sku')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="category_id" class="form-label small fw-semibold">
                        Category <span class="text-danger">*</span>
                    </label>
                    <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                        <option value="">Select Category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" {{ (string) $currentCategory === (string) $category->id ? 'selected' : '' }}>
                                {{ $category->name }}{{ $category->status === 'inactive' ? ' (Inactive)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="unit" class="form-label small fw-semibold">
                        Unit <span class="text-danger">*</span>
                    </label>
                    <select id="unit" name="unit" class="form-select @error('unit') is-invalid @enderror" required>
                        @foreach ($units as $unitOption)
                            <option value="{{ $unitOption }}" {{ $currentUnit === $unitOption ? 'selected' : '' }}>
                                {{ ucfirst($unitOption) }}
                            </option>
                        @endforeach
                    </select>
                    @error('unit')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="description" class="form-label small fw-semibold">Description</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        class="form-control @error('description') is-invalid @enderror"
                        placeholder="Nutritional notes, origin, storage instructions..."
                        maxlength="10000"
                    >{{ old('description', $product->description ?? '') }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        <div class="card card-clean p-4">
            <h6 class="fw-bold mb-3 pb-2 border-bottom">Pricing &amp; Inventory Stock</h6>

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="regular_price" class="form-label small fw-semibold">
                        Regular Price ({{ $currencySymbol }}) <span class="text-danger">*</span>
                    </label>
                    <input
                        type="number"
                        step="0.01"
                        min="0.01"
                        id="regular_price"
                        name="regular_price"
                        value="{{ old('regular_price', $product->regular_price ?? '') }}"
                        class="form-control @error('regular_price') is-invalid @enderror"
                        placeholder="0.00"
                        required
                    >
                    @error('regular_price')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="discount_price" class="form-label small fw-semibold">
                        Discount Price ({{ $currencySymbol }})
                    </label>
                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        id="discount_price"
                        name="discount_price"
                        value="{{ old('discount_price', $product->discount_price ?? '') }}"
                        class="form-control @error('discount_price') is-invalid @enderror"
                        placeholder="Optional sale price"
                    >
                    @error('discount_price')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-4">
                    <label for="stock_quantity" class="form-label small fw-semibold">
                        Stock Quantity <span class="text-danger">*</span>
                    </label>
                    <input
                        type="number"
                        min="0"
                        step="1"
                        id="stock_quantity"
                        name="stock_quantity"
                        value="{{ old('stock_quantity', $product->stock_quantity ?? 0) }}"
                        class="form-control @error('stock_quantity') is-invalid @enderror"
                        required
                    >
                    @error('stock_quantity')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-4">
                    <label for="low_stock_threshold" class="form-label small fw-semibold">
                        Low Stock Alert At
                    </label>
                    <input
                        type="number"
                        min="0"
                        step="1"
                        id="low_stock_threshold"
                        name="low_stock_threshold"
                        value="{{ old('low_stock_threshold', $product->low_stock_threshold ?? 10) }}"
                        class="form-control @error('low_stock_threshold') is-invalid @enderror"
                    >
                    @error('low_stock_threshold')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-4">
                    <label for="status" class="form-label small fw-semibold">
                        Product Status <span class="text-danger">*</span>
                    </label>
                    <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                        <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                    @error('status')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card card-clean p-4 mb-3">
            <h6 class="fw-bold mb-3 pb-2 border-bottom">Product Images</h6>

            <div class="mb-3">
                <label for="images" class="form-label small fw-semibold">
                    Upload Product Images (Multiple)
                </label>
                <input
                    type="file"
                    id="images"
                    name="images[]"
                    multiple
                    accept="image/jpeg,image/png,image/webp"
                    data-multi-image-preview="#productImagesPreviewContainer"
                    data-has-existing="{{ $hasExistingImages ? 'true' : 'false' }}"
                    class="form-control @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror"
                >
                @error('images')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                @error('images.*')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                <div class="form-text">Up to 6 images. JPG, PNG, or WEBP (max 2 MB each).</div>
            </div>

            <div id="productImagesPreviewContainer" class="row g-2 d-none mb-2"></div>

            @if ($hasExistingImages)
                <hr class="my-3">
                <div class="small fw-semibold mb-2 text-muted">Existing Gallery ({{ $product->images->count() }})</div>
                <div class="row g-2">
                    @foreach ($product->images as $img)
                        <div class="col-6">
                            <div class="border rounded-3 p-2 bg-light text-center h-100 d-flex flex-column justify-content-between">
                                <div class="position-relative mb-2">
                                    <img
                                        src="{{ $img->image_url }}"
                                        alt="Product image"
                                        class="img-fluid rounded w-100"
                                        style="height: 92px; object-fit: cover;"
                                    >
                                    @if ($img->is_primary)
                                        <span class="position-absolute top-0 start-0 m-1 badge bg-success">Primary</span>
                                    @endif
                                </div>

                                <div class="d-flex justify-content-center gap-1">
                                    @unless ($img->is_primary)
                                        <button
                                            type="submit"
                                            form="set-primary-image-{{ $img->id }}"
                                            class="btn btn-xs btn-outline-success py-0 px-2 small"
                                            title="Set as primary image"
                                        >
                                            Primary
                                        </button>
                                    @endunless

                                    <button
                                        type="button"
                                        class="btn btn-xs btn-outline-danger py-0 px-2 small"
                                        data-confirm-form="#delete-product-image-{{ $img->id }}"
                                        data-confirm-message="Delete this product image permanently?"
                                        title="Delete image"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-emerald py-2 fw-semibold">
                <i class="bi bi-check2-circle me-1"></i>
                {{ $isEdit ? 'Update Product' : 'Save Product' }}
            </button>
            <a href="{{ route('admin.products.index') }}" class="btn btn-light border py-2">
                Cancel
            </a>
        </div>
    </div>
</div>
