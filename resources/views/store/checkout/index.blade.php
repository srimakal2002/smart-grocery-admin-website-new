@extends('store.layouts.app')

@section('title', 'Checkout')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-1">Checkout</h3>
            <p class="text-muted small mb-0">
                Confirm your delivery address, payment method, and coupon discount.
                @if (!empty($estimatedDeliveryTime))
                    <span class="text-success fw-medium ms-1">(Est. {{ $estimatedDeliveryTime }})</span>
                @endif
            </p>
        </div>
        <a href="{{ route('store.cart.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Cart
        </a>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <form id="checkoutForm" method="POST" action="{{ route('store.checkout.store') }}">
                @csrf

                <div class="card-store p-4 mb-4">
                    <h5 class="fw-bold mb-3 pb-2 border-bottom">Delivery Address</h5>

                    @if ($addresses->isNotEmpty())
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Saved Addresses</label>
                            <div class="vstack gap-2">
                                @foreach ($addresses as $address)
                                    <label class="border rounded-3 p-3 d-flex align-items-start gap-2 cursor-pointer">
                                        <input
                                            type="radio"
                                            name="address_id"
                                            value="{{ $address->id }}"
                                            class="form-check-input mt-1"
                                            {{ (string) old('address_id', $addresses->first()->id) === (string) $address->id ? 'checked' : '' }}
                                        >
                                        <div class="small">
                                            <div class="fw-semibold text-dark">
                                                {{ $address->label ?: 'Saved Address' }} &mdash; {{ $address->recipient_name }}
                                            </div>
                                            <div class="text-muted">{{ $address->formatted_address }}</div>
                                            <div class="text-muted">Phone: {{ $address->phone }}</div>
                                        </div>
                                    </label>
                                @endforeach
                                <label class="border rounded-3 p-3 d-flex align-items-center gap-2 cursor-pointer">
                                    <input
                                        type="radio"
                                        name="address_id"
                                        value=""
                                        class="form-check-input mt-0"
                                        {{ old('address_id') === '' ? 'checked' : '' }}
                                    >
                                    <span class="small fw-semibold">Ship to a new delivery address</span>
                                </label>
                            </div>
                        </div>
                    @endif

                    <div id="newAddressFields" class="row g-3 {{ $addresses->isNotEmpty() && old('address_id', $addresses->first()->id) ? 'd-none' : '' }}">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small">Recipient Name</label>
                            <input type="text" name="recipient_name" value="{{ old('recipient_name', $customer->name) }}"
                                   class="form-control @error('recipient_name') is-invalid @enderror">
                            @error('recipient_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small">Phone Number</label>
                            <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}"
                                   class="form-control @error('phone') is-invalid @enderror">
                            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Address Line 1</label>
                            <input type="text" name="address_line_1" value="{{ old('address_line_1') }}"
                                   class="form-control @error('address_line_1') is-invalid @enderror">
                            @error('address_line_1') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Address Line 2 (Optional)</label>
                            <input type="text" name="address_line_2" value="{{ old('address_line_2') }}" class="form-control">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold small">City</label>
                            <input type="text" name="city" value="{{ old('city') }}"
                                   class="form-control @error('city') is-invalid @enderror">
                            @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold small">State</label>
                            <input type="text" name="state" value="{{ old('state') }}"
                                   class="form-control @error('state') is-invalid @enderror">
                            @error('state') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold small">Postal Code</label>
                            <input type="text" name="postal_code" value="{{ old('postal_code') }}"
                                   class="form-control @error('postal_code') is-invalid @enderror">
                            @error('postal_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="card-store p-4">
                    <h5 class="fw-bold mb-3 pb-2 border-bottom">Payment Method &amp; Notes</h5>

                    @php
                        $defaultMethod = old('payment_method', $codEnabled ? 'cod' : ($razorpayEnabled ? 'razorpay' : ''));
                    @endphp

                    <div class="row g-3 mb-3">
                        @if ($codEnabled)
                            <div class="col-12 col-md-6">
                                <label class="border rounded-3 p-3 d-flex align-items-center gap-2">
                                    <input type="radio" name="payment_method" value="cod" class="form-check-input mt-0"
                                           {{ $defaultMethod === 'cod' ? 'checked' : '' }}>
                                    <div>
                                        <div class="fw-semibold small">Cash on Delivery</div>
                                        <div class="text-muted" style="font-size: 0.78rem;">Pay when groceries arrive</div>
                                    </div>
                                </label>
                            </div>
                        @endif

                        @if ($razorpayEnabled)
                            <div class="col-12 col-md-6">
                                <label class="border rounded-3 p-3 d-flex align-items-center gap-2">
                                    <input type="radio" name="payment_method" value="razorpay" class="form-check-input mt-0"
                                           {{ $defaultMethod === 'razorpay' ? 'checked' : '' }}>
                                    <div>
                                        <div class="fw-semibold small">Razorpay Online</div>
                                        <div class="text-muted" style="font-size: 0.78rem;">UPI, Cards, Netbanking</div>
                                    </div>
                                </label>
                            </div>
                        @endif
                    </div>

                    @error('payment_method')
                        <div class="text-danger small mb-3">{{ $message }}</div>
                    @enderror

                    <div>
                        <label for="orderNotes" class="form-label fw-semibold small">Delivery Instructions (Optional)</label>
                        <textarea id="orderNotes" name="notes" rows="2" class="form-control"
                                  placeholder="e.g., Leave package at security desk...">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card-store p-4 mb-4">
                <h6 class="fw-bold mb-3">Promo Code</h6>

                @if ($appliedCoupon)
                    <div class="alert alert-success py-2 px-3 d-flex justify-content-between align-items-center mb-3">
                        <div class="small">
                            <i class="bi bi-ticket-perforated-fill me-1"></i>
                            Applied: <strong>{{ $appliedCoupon->code }}</strong>
                        </div>
                        <form method="POST" action="{{ route('store.cart.coupon.remove') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none p-0 fw-semibold">
                                Remove
                            </button>
                        </form>
                    </div>
                @endif

                <form method="POST" action="{{ route('store.cart.coupon.apply') }}">
                    @csrf
                    <div class="input-group">
                        <input
                            type="text"
                            name="coupon_code"
                            value="{{ old('coupon_code') }}"
                            class="form-control text-uppercase @error('coupon_code') is-invalid @enderror"
                            placeholder="Enter coupon code"
                            required
                        >
                        <button type="submit" class="btn btn-outline-success fw-semibold">Apply</button>
                    </div>
                    @error('coupon_code')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </form>
            </div>

            <div class="card-store p-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Order Summary</h6>

                <div class="vstack gap-2 mb-3 small">
                    @foreach ($items as $item)
                        <div class="d-flex justify-content-between">
                            <span>{{ $item['product']->name }} &times; {{ $item['quantity'] }}</span>
                            <span class="fw-medium">{{ $currencySymbol }}{{ number_format($item['line_total'], 2) }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="border-top pt-3 small">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span>{{ $currencySymbol }}{{ number_format($subtotal, 2) }}</span>
                    </div>
                    @if ($discountAmount > 0)
                        <div class="d-flex justify-content-between mb-2 text-success fw-semibold">
                            <span>Coupon Discount ({{ $appliedCoupon?->code }})</span>
                            <span>-{{ $currencySymbol }}{{ number_format($discountAmount, 2) }}</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Delivery Charge</span>
                        <span>
                            @if ($qualifiesForFreeDelivery)
                                <span class="text-success fw-semibold">FREE</span>
                            @else
                                {{ $currencySymbol }}{{ number_format($deliveryCharge, 2) }}
                            @endif
                        </span>
                    </div>
                </div>

                <div class="d-flex justify-content-between pt-3 border-top mb-4">
                    <span class="fw-bold">Grand Total</span>
                    <span class="fw-bold fs-5 text-success">{{ $currencySymbol }}{{ number_format($total, 2) }}</span>
                </div>

                <button type="submit" form="checkoutForm" class="btn btn-emerald w-100 fw-semibold py-2">
                    <i class="bi bi-lock-fill me-1"></i> Place Order
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const addressRadios = document.querySelectorAll('input[name="address_id"]');
    const newFields = document.getElementById('newAddressFields');
    if (addressRadios.length > 0 && newFields) {
        const toggleAddressFields = () => {
            const selected = document.querySelector('input[name="address_id"]:checked');
            const showNew = !selected || selected.value === '';
            newFields.classList.toggle('d-none', !showNew);
        };
        addressRadios.forEach((radio) => radio.addEventListener('change', toggleAddressFields));
        toggleAddressFields();
    }
});
</script>
@endpush
