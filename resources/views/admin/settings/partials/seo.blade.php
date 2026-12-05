<div class="card card-clean p-4">
    <div class="pb-3 mb-4 border-bottom">
        <h5 class="fw-bold mb-1">SEO Settings</h5>
        <p class="text-muted small mb-0">Configure search engine meta tags, canonical website URL, and Open Graph share image.</p>
    </div>

    <form method="POST" action="{{ route('admin.settings.seo.update') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label for="metaTitle" class="form-label fw-semibold">Meta Title <span class="text-danger">*</span></label>
                <input type="text" id="metaTitle" name="meta_title" maxlength="160"
                       value="{{ old('meta_title', $settings['meta_title']) }}"
                       class="form-control @error('meta_title') is-invalid @enderror" required>
                @error('meta_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="websiteUrl" class="form-label fw-semibold">Website URL</label>
                <input type="url" id="websiteUrl" name="website_url"
                       value="{{ old('website_url', $settings['website_url']) }}"
                       placeholder="https://freshmart.example.com"
                       class="form-control @error('website_url') is-invalid @enderror">
                @error('website_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <label for="metaDescription" class="form-label fw-semibold">Meta Description</label>
                <textarea id="metaDescription" name="meta_description" rows="3" maxlength="320"
                          class="form-control @error('meta_description') is-invalid @enderror">{{ old('meta_description', $settings['meta_description']) }}</textarea>
                @error('meta_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <label for="metaKeywords" class="form-label fw-semibold">Meta Keywords</label>
                <input type="text" id="metaKeywords" name="meta_keywords" maxlength="500"
                       value="{{ old('meta_keywords', $settings['meta_keywords']) }}"
                       placeholder="smart grocery, fresh produce, organic delivery"
                       class="form-control @error('meta_keywords') is-invalid @enderror">
                @error('meta_keywords') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <div class="border rounded-3 p-3 bg-light">
                    <label for="ogImageInput" class="form-label fw-semibold">Open Graph Image</label>
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <img id="ogImagePreview"
                             src="{{ $settings['og_image_url'] ?? '' }}"
                             alt="Open Graph Image Preview"
                             class="rounded border bg-white object-fit-cover {{ $settings['og_image_url'] ? '' : 'd-none' }}"
                             style="width: 140px; height: 74px;">
                        <div id="ogImagePlaceholder"
                             class="rounded border bg-white text-muted d-flex align-items-center justify-content-center {{ $settings['og_image_url'] ? 'd-none' : '' }}"
                             style="width: 140px; height: 74px;">
                            <i class="bi bi-image fs-4"></i>
                        </div>
                        <div class="flex-grow-1">
                            <input type="file" id="ogImageInput" name="og_image"
                                   accept="image/png,image/jpeg,image/webp"
                                   data-image-preview="#ogImagePreview"
                                   data-preview-placeholder="#ogImagePlaceholder"
                                   class="form-control form-control-sm @error('og_image') is-invalid @enderror">
                            <div class="form-text">Recommended 1200x630px PNG, JPG, or WEBP (max 2MB).</div>
                            @error('og_image') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    @if ($settings['og_image_url'])
                        <div class="form-check small mt-2">
                            <input class="form-check-input" type="checkbox" name="remove_og_image" value="1" id="removeOgImage">
                            <label class="form-check-label text-danger" for="removeOgImage">Remove current Open Graph image</label>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-end">
            <button type="submit" class="btn btn-emerald fw-semibold px-4">
                <i class="bi bi-check2-circle me-1"></i> Save SEO Settings
            </button>
        </div>
    </form>
</div>
