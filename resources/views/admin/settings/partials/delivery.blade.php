<div class="card card-clean p-4">
    <div class="pb-3 mb-4 border-bottom">
        <h5 class="fw-bold mb-1">Delivery Settings</h5>
        <p class="text-muted small mb-0">Control delivery availability, fees, free delivery thresholds, and minimum order rules.</p>
    </div>

    <form method="POST" action="{{ route('admin.settings.delivery.update') }}" novalidate>
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-12">
                <div class="form-check form-switch p-3 border rounded-3 bg-light d-flex align-items-center justify-content-between">
                    <div>
                        <label class="form-check-label fw-semibold d-block" for="deliveryEnabled">
                            Enable Doorstep Delivery
                        </label>
                        <span class="small text-muted">When disabled, customers cannot place new delivery orders at checkout.</span>
                    </div>
                    <input class="form-check-input fs-5 m-0" type="checkbox" role="switch"
                           id="deliveryEnabled" name="delivery_enabled" value="1"
                           {{ old('delivery_enabled', $settings['delivery_enabled']) ? 'checked' : '' }}>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <label for="deliveryCharge" class="form-label fw-semibold">Delivery Charges ({{ $settings['currency_symbol'] }}) <span class="text-danger">*</span></label>
                <input type="number" step="0.01" min="0" id="deliveryCharge" name="delivery_charge"
                       value="{{ old('delivery_charge', $settings['delivery_charge']) }}"
                       class="form-control @error('delivery_charge') is-invalid @enderror" required>
                @error('delivery_charge') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="freeDeliveryMinAmount" class="form-label fw-semibold">Free Delivery Minimum ({{ $settings['currency_symbol'] }})</label>
                <input type="number" step="0.01" min="0" id="freeDeliveryMinAmount" name="free_delivery_min_amount"
                       value="{{ old('free_delivery_min_amount', $settings['free_delivery_min_amount']) }}"
                       class="form-control @error('free_delivery_min_amount') is-invalid @enderror">
                @error('free_delivery_min_amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">Set 0 to disable free delivery threshold.</div>
            </div>

            <div class="col-12 col-md-4">
                <label for="minOrderAmount" class="form-label fw-semibold">Minimum Order Amount ({{ $settings['currency_symbol'] }})</label>
                <input type="number" step="0.01" min="0" id="minOrderAmount" name="min_order_amount"
                       value="{{ old('min_order_amount', $settings['min_order_amount']) }}"
                       class="form-control @error('min_order_amount') is-invalid @enderror">
                @error('min_order_amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">Set 0 for no minimum cart subtotal.</div>
            </div>

            <div class="col-12 col-md-8">
                <label for="estimatedDeliveryTime" class="form-label fw-semibold">Estimated Delivery Time</label>
                <input type="text" id="estimatedDeliveryTime" name="estimated_delivery_time"
                       value="{{ old('estimated_delivery_time', $settings['estimated_delivery_time']) }}"
                       placeholder="e.g., 30 - 45 mins"
                       class="form-control @error('estimated_delivery_time') is-invalid @enderror">
                @error('estimated_delivery_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="currencySymbol" class="form-label fw-semibold">Currency Symbol</label>
                <input type="text" id="currencySymbol" name="currency_symbol" maxlength="10"
                       value="{{ old('currency_symbol', $settings['currency_symbol']) }}"
                       class="form-control @error('currency_symbol') is-invalid @enderror">
                @error('currency_symbol') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-end">
            <button type="submit" class="btn btn-emerald fw-semibold px-4">
                <i class="bi bi-check2-circle me-1"></i> Save Delivery Settings
            </button>
        </div>
    </form>
</div>
