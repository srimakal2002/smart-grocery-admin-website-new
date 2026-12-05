@php
    $isEdit = isset($category);
    $currentStatus = old('status', $category->status ?? 'active');
@endphp

<div class="row g-4">
    <div class="col-12 col-lg-8">
        <div class="card card-clean p-4">
            <h6 class="fw-bold mb-3 pb-2 border-bottom">Category Details</h6>

            <div class="mb-3">
                <label for="name" class="form-label fw-semibold small">
                    Category Name <span class="text-danger">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $category->name ?? '') }}"
                    data-slug-source="#slug"
                    class="form-control @error('name') is-invalid @enderror"
                    placeholder="e.g. Fresh Fruits & Vegetables"
                    required
                    maxlength="150"
                >
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="slug" class="form-label fw-semibold small">
                    Category Slug <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted small">/category/</span>
                    <input
                        type="text"
                        id="slug"
                        name="slug"
                        value="{{ old('slug', $category->slug ?? '') }}"
                        class="form-control @error('slug') is-invalid @enderror"
                        placeholder="fresh-fruits-vegetables"
                        maxlength="170"
                    >
                    @error('slug')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-text">
                    Auto-generated from name if left blank. Must be unique across all categories.
                </div>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label fw-semibold small">Description</label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    class="form-control @error('description') is-invalid @enderror"
                    placeholder="Short description of products belonging to this category..."
                    maxlength="2000"
                >{{ old('description', $category->description ?? '') }}</textarea>
                @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="status" class="form-label fw-semibold small">
                    Status <span class="text-danger">*</span>
                </label>
                <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                    <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>Active (Visible in storefront)</option>
                    <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>Inactive (Hidden from storefront)</option>
                </select>
                @error('status')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card card-clean p-4">
            <h6 class="fw-bold mb-3 pb-2 border-bottom">Category Image</h6>

            <div class="mb-3 text-center">
                <div class="border rounded-3 bg-light p-3 d-flex align-items-center justify-content-center" style="min-height: 200px;">
                    <img
                        id="categoryImagePreview"
                        src="{{ $isEdit && $category->image_url ? $category->image_url : '' }}"
                        alt="Category preview"
                        class="img-fluid rounded {{ $isEdit && $category->image_url ? '' : 'd-none' }}"
                        style="max-height: 180px; object-fit: contain;"
                    >
                    <div id="categoryImagePlaceholder" class="text-muted {{ $isEdit && $category->image_url ? 'd-none' : '' }}">
                        <i class="bi bi-cloud-arrow-up fs-1 text-success opacity-75 d-block mb-1"></i>
                        <span class="small">No image selected</span>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label for="image" class="form-label fw-semibold small">Upload Image</label>
                <input
                    type="file"
                    id="image"
                    name="image"
                    accept="image/jpeg,image/png,image/webp"
                    data-image-preview="#categoryImagePreview"
                    data-preview-placeholder="#categoryImagePlaceholder"
                    class="form-control @error('image') is-invalid @enderror"
                >
                @error('image')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Allowed: JPG, PNG, WEBP. Max size: 2 MB.</div>
            </div>

            @if ($isEdit && $category->image)
                <div class="form-check mt-2">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        name="remove_image"
                        id="remove_image"
                        value="1"
                        {{ old('remove_image') ? 'checked' : '' }}
                    >
                    <label class="form-check-label small text-danger" for="remove_image">
                        Remove existing image
                    </label>
                </div>
            @endif
        </div>

        <div class="d-grid gap-2 mt-3">
            <button type="submit" class="btn btn-emerald py-2 fw-semibold">
                <i class="bi bi-check2-circle me-1"></i>
                {{ $isEdit ? 'Update Category' : 'Save Category' }}
            </button>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-light border py-2">
                Cancel
            </a>
        </div>
    </div>
</div>
