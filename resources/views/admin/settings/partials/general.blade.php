<div class="card card-clean p-4">
    <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
        <div>
            <h5 class="fw-bold mb-1">General Website Settings</h5>
            <p class="text-muted small mb-0">Manage website branding, logo, favicon, contact channels, and footer copyright.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.general.update') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label for="siteName" class="form-label fw-semibold">Website Name <span class="text-danger">*</span></label>
                <input type="text" id="siteName" name="site_name"
                       value="{{ old('site_name', $settings['site_name']) }}"
                       class="form-control @error('site_name') is-invalid @enderror" required>
                @error('site_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="siteTagline" class="form-label fw-semibold">Website Tagline</label>
                <input type="text" id="siteTagline" name="site_tagline"
                       value="{{ old('site_tagline', $settings['site_tagline']) }}"
                       class="form-control @error('site_tagline') is-invalid @enderror">
                @error('site_tagline') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <label for="siteDescription" class="form-label fw-semibold">Website Description</label>
                <textarea id="siteDescription" name="site_description" rows="3"
                          class="form-control @error('site_description') is-invalid @enderror">{{ old('site_description', $settings['site_description']) }}</textarea>
                @error('site_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="contactEmail" class="form-label fw-semibold">Contact Email <span class="text-danger">*</span></label>
                <input type="email" id="contactEmail" name="contact_email"
                       value="{{ old('contact_email', $settings['contact_email']) }}"
                       class="form-control @error('contact_email') is-invalid @enderror" required>
                @error('contact_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="phoneNumber" class="form-label fw-semibold">Contact Phone Number <span class="text-danger">*</span></label>
                <input type="text" id="phoneNumber" name="phone_number"
                       value="{{ old('phone_number', $settings['phone_number']) }}"
                       class="form-control @error('phone_number') is-invalid @enderror" required>
                @error('phone_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="whatsappNumber" class="form-label fw-semibold">WhatsApp Number</label>
                <input type="text" id="whatsappNumber" name="whatsapp_number"
                       value="{{ old('whatsapp_number', $settings['whatsapp_number']) }}"
                       class="form-control @error('whatsapp_number') is-invalid @enderror">
                @error('whatsapp_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <label for="businessAddress" class="form-label fw-semibold">Business Address <span class="text-danger">*</span></label>
                <textarea id="businessAddress" name="address" rows="2"
                          class="form-control @error('address') is-invalid @enderror" required>{{ old('address', $settings['address']) }}</textarea>
                @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <label for="copyrightText" class="form-label fw-semibold">Copyright Text</label>
                <input type="text" id="copyrightText" name="copyright_text"
                       value="{{ old('copyright_text', $settings['copyright_text']) }}"
                       class="form-control @error('copyright_text') is-invalid @enderror">
                @error('copyright_text') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <!-- Logo Upload & Preview -->
            <div class="col-12 col-md-6">
                <div class="border rounded-3 p-3 bg-light h-100">
                    <label for="siteLogoInput" class="form-label fw-semibold">Website Logo</label>
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <img id="siteLogoPreview"
                             src="{{ $settings['site_logo_url'] ?? '' }}"
                             alt="Website Logo Preview"
                             class="rounded border bg-white p-1 object-fit-contain {{ $settings['site_logo_url'] ? '' : 'd-none' }}"
                             style="width: 72px; height: 72px;">
                        <div id="siteLogoPlaceholder"
                             class="rounded border bg-white text-muted d-flex align-items-center justify-content-center {{ $settings['site_logo_url'] ? 'd-none' : '' }}"
                             style="width: 72px; height: 72px;">
                            <i class="bi bi-image fs-4"></i>
                        </div>
                        <div class="flex-grow-1">
                            <input type="file" id="siteLogoInput" name="site_logo"
                                   accept="image/png,image/jpeg,image/webp"
                                   data-image-preview="#siteLogoPreview"
                                   data-preview-placeholder="#siteLogoPlaceholder"
                                   class="form-control form-control-sm @error('site_logo') is-invalid @enderror">
                            <div class="form-text">PNG, JPG, WEBP up to 2MB.</div>
                            @error('site_logo') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    @if ($settings['site_logo_url'])
                        <div class="form-check small mt-2">
                            <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="removeLogo">
                            <label class="form-check-label text-danger" for="removeLogo">Remove current logo</label>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Favicon Upload & Preview -->
            <div class="col-12 col-md-6">
                <div class="border rounded-3 p-3 bg-light h-100">
                    <label for="siteFaviconInput" class="form-label fw-semibold">Favicon</label>
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <img id="siteFaviconPreview"
                             src="{{ $settings['site_favicon_url'] ?? '' }}"
                             alt="Favicon Preview"
                             class="rounded border bg-white p-1 object-fit-contain {{ $settings['site_favicon_url'] ? '' : 'd-none' }}"
                             style="width: 48px; height: 48px;">
                        <div id="siteFaviconPlaceholder"
                             class="rounded border bg-white text-muted d-flex align-items-center justify-content-center {{ $settings['site_favicon_url'] ? 'd-none' : '' }}"
                             style="width: 48px; height: 48px;">
                            <i class="bi bi-app-indicator"></i>
                        </div>
                        <div class="flex-grow-1">
                            <input type="file" id="siteFaviconInput" name="site_favicon"
                                   accept=".ico,image/png,image/jpeg,image/webp"
                                   data-image-preview="#siteFaviconPreview"
                                   data-preview-placeholder="#siteFaviconPlaceholder"
                                   class="form-control form-control-sm @error('site_favicon') is-invalid @enderror">
                            <div class="form-text">ICO, PNG, JPG, WEBP up to 1MB.</div>
                            @error('site_favicon') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    @if ($settings['site_favicon_url'])
                        <div class="form-check small mt-2">
                            <input class="form-check-input" type="checkbox" name="remove_favicon" value="1" id="removeFavicon">
                            <label class="form-check-label text-danger" for="removeFavicon">Remove current favicon</label>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-end">
            <button type="submit" class="btn btn-emerald fw-semibold px-4">
                <i class="bi bi-check2-circle me-1"></i> Save General Settings
            </button>
        </div>
    </form>
</div>
