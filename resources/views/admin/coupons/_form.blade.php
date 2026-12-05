@php
    $editing = isset($coupon);
    $selectedType = old('type', $coupon->type ?? \App\Models\Coupon::TYPE_PERCENTAGE);
    $startsAtValue = old('starts_at', isset($coupon) && $coupon->starts_at ? $coupon->starts_at->format('Y-m-d\TH:i') : '');
    $expiresAtValue = old('expires_at', isset($coupon) && $coupon->expires_at ? $coupon->expires_at->format('Y-m-d\TH:i') : '');
@endphp

<div class="row g-4">
    <div class="col-12 col-lg-8">
        <div class="card card-clean p-4 mb-4">
            <h6 class="fw-bold mb-3 pb-2 border-bottom">Coupon Details</h6>

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="couponCode" class="form-label fw-semibold">
                        Coupon Code <span class="text-danger">*</span>
                    </label>
                    <input
                        type="text"
                        id="couponCode"
                        name="code"
                        value="{{ old('code', $coupon->code ?? '') }}"
                        class="form-control text-uppercase @error('code') is-invalid @enderror"
                        placeholder="e.g., FRESH20"
                        maxlength="50"
                        required
                    >
                    @error('code')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Uppercase letters, numbers, hyphens (-), or underscores (_).</div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="couponStatus" class="form-label fw-semibold">
                        Coupon Status <span class="text-danger">*</span>
                    </label>
                    <select id="couponStatus" name="is_active" class="form-select @error('is_active') is-invalid @enderror">
                        <option value="1" {{ (string) old('is_active', isset($coupon) ? (int) $coupon->is_active : 1) === '1' ? 'selected' : '' }}>
                            Active (Available for redemption)
                        </option>
                        <option value="0" {{ (string) old('is_active', isset($coupon) ? (int) $coupon->is_active : 1) === '0' ? 'selected' : '' }}>
                            Inactive (Disabled)
                        </option>
                    </select>
                    @error('is_active')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="couponDescription" class="form-label fw-semibold">Coupon Description</label>
                    <textarea
                        id="couponDescription"
                        name="description"
                        rows="3"
                        maxlength="500"
                        class="form-control @error('description') is-invalid @enderror"
                        placeholder="Describe eligibility or offer details (e.g., Get 20% off fresh vegetables above ₹500)..."
                    >{{ old('description', $coupon->description ?? '') }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        <div class="card card-clean p-4">
            <h6 class="fw-bold mb-3 pb-2 border-bottom">Discount Rules &amp; Thresholds</h6>

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="discountType" class="form-label fw-semibold">
                        Discount Type <span class="text-danger">*</span>
                    </label>
                    <select id="discountType" name="type" class="form-select @error('type') is-invalid @enderror">
                        <option value="percentage" {{ $selectedType === 'percentage' ? 'selected' : '' }}>
                            Percentage (%)
                        </option>
                        <option value="fixed" {{ $selectedType === 'fixed' ? 'selected' : '' }}>
                            Fixed Amount ({{ $currencySymbol }})
                        </option>
                    </select>
                    @error('type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="discountValue" class="form-label fw-semibold">
                        Discount Value <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light" id="discountValuePrefix">
                            {{ $selectedType === 'fixed' ? $currencySymbol : '%' }}
                        </span>
                        <input
                            type="number"
                            step="0.01"
                            min="0.01"
                            id="discountValue"
                            name="value"
                            value="{{ old('value', $coupon->value ?? '') }}"
                            class="form-control @error('value') is-invalid @enderror"
                            placeholder="e.g., 15"
                            required
                        >
                        @error('value')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-text" id="discountValueHelp">
                        {{ $selectedType === 'percentage' ? 'Percentage between 0.01 and 100.' : 'Fixed amount deducted from order subtotal.' }}
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="minOrderAmount" class="form-label fw-semibold">
                        Minimum Order Amount ({{ $currencySymbol }})
                    </label>
                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        id="minOrderAmount"
                        name="min_order_amount"
                        value="{{ old('min_order_amount', $coupon->min_order_amount ?? '0') }}"
                        class="form-control @error('min_order_amount') is-invalid @enderror"
                    >
                    @error('min_order_amount')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Set 0 for no minimum order subtotal requirement.</div>
                </div>

                <div class="col-12 col-md-6" id="maxDiscountGroup">
                    <label for="maxDiscountAmount" class="form-label fw-semibold">
                        Maximum Discount Amount ({{ $currencySymbol }})
                    </label>
                    <input
                        type="number"
                        step="0.01"
                        min="0.01"
                        id="maxDiscountAmount"
                        name="max_discount_amount"
                        value="{{ old('max_discount_amount', $coupon->max_discount_amount ?? '') }}"
                        class="form-control @error('max_discount_amount') is-invalid @enderror"
                        placeholder="Optional cap (e.g., 200)"
                        {{ $selectedType === 'fixed' ? 'disabled' : '' }}
                    >
                    @error('max_discount_amount')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Applies to percentage coupons to cap maximum discount.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card card-clean p-4 mb-4">
            <h6 class="fw-bold mb-3 pb-2 border-bottom">Usage Limits</h6>

            <div class="mb-3">
                <label for="usageLimit" class="form-label fw-semibold">Total Usage Limit</label>
                <input
                    type="number"
                    min="1"
                    step="1"
                    id="usageLimit"
                    name="usage_limit"
                    value="{{ old('usage_limit', $coupon->usage_limit ?? '') }}"
                    class="form-control @error('usage_limit') is-invalid @enderror"
                    placeholder="Leave blank for unlimited"
                >
                @error('usage_limit')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Maximum total redemptions across all customers.</div>
            </div>

            <div>
                <label for="perCustomerLimit" class="form-label fw-semibold">Per Customer Usage Limit</label>
                <input
                    type="number"
                    min="1"
                    step="1"
                    id="perCustomerLimit"
                    name="per_customer_limit"
                    value="{{ old('per_customer_limit', $coupon->per_customer_limit ?? '') }}"
                    class="form-control @error('per_customer_limit') is-invalid @enderror"
                    placeholder="Leave blank for unlimited"
                >
                @error('per_customer_limit')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Maximum redemptions allowed per registered customer.</div>
            </div>
        </div>

        <div class="card card-clean p-4 mb-4">
            <h6 class="fw-bold mb-3 pb-2 border-bottom">Validity Schedule</h6>

            <div class="mb-3">
                <label for="startsAt" class="form-label fw-semibold">Start Date &amp; Time</label>
                <input
                    type="datetime-local"
                    id="startsAt"
                    name="starts_at"
                    value="{{ $startsAtValue }}"
                    class="form-control @error('starts_at') is-invalid @enderror"
                >
                @error('starts_at')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="expiresAt" class="form-label fw-semibold">Expiry Date &amp; Time</label>
                <input
                    type="datetime-local"
                    id="expiresAt"
                    name="expires_at"
                    value="{{ $expiresAtValue }}"
                    class="form-control @error('expires_at') is-invalid @enderror"
                >
                @error('expires_at')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Leave blank if the coupon does not expire.</div>
            </div>
        </div>

        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-emerald fw-semibold py-2">
                <i class="bi bi-check2-circle me-1"></i>
                {{ $editing ? 'Update Coupon' : 'Create Coupon' }}
            </button>
            <a href="{{ route('admin.coupons.index') }}" class="btn btn-light border">
                Cancel
            </a>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const typeSelect = document.getElementById('discountType');
    const prefixEl = document.getElementById('discountValuePrefix');
    const helpEl = document.getElementById('discountValueHelp');
    const maxInput = document.getElementById('maxDiscountAmount');
    const codeInput = document.getElementById('couponCode');
    const currency = @json($currencySymbol);

    if (codeInput) {
        codeInput.addEventListener('input', () => {
            codeInput.value = codeInput.value.toUpperCase().replace(/\s+/g, '');
        });
    }

    if (typeSelect && prefixEl && helpEl && maxInput) {
        const syncDiscountUi = () => {
            const isFixed = typeSelect.value === 'fixed';
            prefixEl.textContent = isFixed ? currency : '%';
            helpEl.textContent = isFixed
                ? 'Fixed amount deducted from order subtotal (capped at subtotal).'
                : 'Percentage between 0.01 and 100.';
            maxInput.disabled = isFixed;
            if (isFixed) {
                maxInput.value = '';
            }
        };

        typeSelect.addEventListener('change', syncDiscountUi);
        syncDiscountUi();
    }
});
</script>
@endpush
