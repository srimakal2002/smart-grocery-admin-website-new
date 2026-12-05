<div class="card card-clean p-4">
    <div class="pb-3 mb-4 border-bottom">
        <h5 class="fw-bold mb-1">Social Media Settings</h5>
        <p class="text-muted small mb-0">Add official social profile URLs displayed in the customer website footer.</p>
    </div>

    <form method="POST" action="{{ route('admin.settings.social.update') }}" novalidate>
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label for="facebookUrl" class="form-label fw-semibold">
                    <i class="bi bi-facebook text-primary me-1"></i> Facebook URL
                </label>
                <input type="url" id="facebookUrl" name="facebook_url"
                       value="{{ old('facebook_url', $settings['facebook_url']) }}"
                       placeholder="https://facebook.com/freshmart"
                       class="form-control @error('facebook_url') is-invalid @enderror">
                @error('facebook_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="instagramUrl" class="form-label fw-semibold">
                    <i class="bi bi-instagram text-danger me-1"></i> Instagram URL
                </label>
                <input type="url" id="instagramUrl" name="instagram_url"
                       value="{{ old('instagram_url', $settings['instagram_url']) }}"
                       placeholder="https://instagram.com/freshmart"
                       class="form-control @error('instagram_url') is-invalid @enderror">
                @error('instagram_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="youtubeUrl" class="form-label fw-semibold">
                    <i class="bi bi-youtube text-danger me-1"></i> YouTube URL
                </label>
                <input type="url" id="youtubeUrl" name="youtube_url"
                       value="{{ old('youtube_url', $settings['youtube_url']) }}"
                       placeholder="https://youtube.com/@freshmart"
                       class="form-control @error('youtube_url') is-invalid @enderror">
                @error('youtube_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="whatsappUrl" class="form-label fw-semibold">
                    <i class="bi bi-whatsapp text-success me-1"></i> WhatsApp URL
                </label>
                <input type="url" id="whatsappUrl" name="whatsapp_url"
                       value="{{ old('whatsapp_url', $settings['whatsapp_url']) }}"
                       placeholder="https://wa.me/919876543210"
                       class="form-control @error('whatsapp_url') is-invalid @enderror">
                @error('whatsapp_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-end">
            <button type="submit" class="btn btn-emerald fw-semibold px-4">
                <i class="bi bi-check2-circle me-1"></i> Save Social Links
            </button>
        </div>
    </form>
</div>
