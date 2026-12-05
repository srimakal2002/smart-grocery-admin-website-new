<div class="card card-clean p-4">
    <div class="pb-3 mb-4 border-bottom">
        <h5 class="fw-bold mb-1">Store Information</h5>
        <p class="text-muted small mb-0">Configure store outlet details displayed on customer footers and order invoices.</p>
    </div>

    <form method="POST" action="{{ route('admin.settings.store.update') }}" novalidate>
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-12 col-md-4">
                <label for="storeName" class="form-label fw-semibold">Store Name <span class="text-danger">*</span></label>
                <input type="text" id="storeName" name="store_name"
                       value="{{ old('store_name', $settings['store_name']) }}"
                       class="form-control @error('store_name') is-invalid @enderror" required>
                @error('store_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="storeEmail" class="form-label fw-semibold">Store Email <span class="text-danger">*</span></label>
                <input type="email" id="storeEmail" name="store_email"
                       value="{{ old('store_email', $settings['store_email']) }}"
                       class="form-control @error('store_email') is-invalid @enderror" required>
                @error('store_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="storePhone" class="form-label fw-semibold">Store Phone <span class="text-danger">*</span></label>
                <input type="text" id="storePhone" name="store_phone"
                       value="{{ old('store_phone', $settings['store_phone']) }}"
                       class="form-control @error('store_phone') is-invalid @enderror" required>
                @error('store_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <label for="storeAddress" class="form-label fw-semibold">Store Address <span class="text-danger">*</span></label>
                <textarea id="storeAddress" name="store_address" rows="2"
                          class="form-control @error('store_address') is-invalid @enderror" required>{{ old('store_address', $settings['store_address']) }}</textarea>
                @error('store_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-3">
                <label for="storeCity" class="form-label fw-semibold">City <span class="text-danger">*</span></label>
                <input type="text" id="storeCity" name="store_city"
                       value="{{ old('store_city', $settings['store_city']) }}"
                       class="form-control @error('store_city') is-invalid @enderror" required>
                @error('store_city') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-3">
                <label for="storeState" class="form-label fw-semibold">State <span class="text-danger">*</span></label>
                <input type="text" id="storeState" name="store_state"
                       value="{{ old('store_state', $settings['store_state']) }}"
                       class="form-control @error('store_state') is-invalid @enderror" required>
                @error('store_state') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-3">
                <label for="storeCountry" class="form-label fw-semibold">Country <span class="text-danger">*</span></label>
                <input type="text" id="storeCountry" name="store_country"
                       value="{{ old('store_country', $settings['store_country']) }}"
                       class="form-control @error('store_country') is-invalid @enderror" required>
                @error('store_country') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-3">
                <label for="storePincode" class="form-label fw-semibold">Pincode <span class="text-danger">*</span></label>
                <input type="text" id="storePincode" name="store_pincode"
                       value="{{ old('store_pincode', $settings['store_pincode']) }}"
                       class="form-control @error('store_pincode') is-invalid @enderror" required>
                @error('store_pincode') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-end">
            <button type="submit" class="btn btn-emerald fw-semibold px-4">
                <i class="bi bi-check2-circle me-1"></i> Save Store Information
            </button>
        </div>
    </form>
</div>
