@extends('store.layouts.app')

@section('title', 'Complete Razorpay Payment')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-lg-7">
            <div class="card-store p-4 p-lg-5">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                    <div>
                        <h4 class="fw-bold mb-1">Razorpay Online Payment</h4>
                        <div class="small text-muted">Order #{{ $order->order_number }}</div>
                    </div>
                    <span class="fs-4 fw-bold text-success">
                        {{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}
                    </span>
                </div>

                <div class="alert alert-light border small mb-4">
                    <i class="bi bi-shield-lock-fill text-success me-1"></i>
                    Payments are verified server-side using HMAC-SHA256 signature validation before your order is marked paid.
                </div>

                @if ($razorpayKeyId)
                    <div class="mb-4">
                        <button type="button" id="launchRazorpayBtn" class="btn btn-emerald w-100 fw-semibold py-2">
                            <i class="bi bi-credit-card me-1"></i> Pay {{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }} with Razorpay
                        </button>
                    </div>
                @endif

                <form id="razorpayVerifyForm" method="POST" action="{{ route('store.checkout.razorpay.verify', $order) }}">
                    @csrf

                    <h6 class="fw-bold mb-3 small text-uppercase text-muted">Gateway Verification Reference</h6>

                    <div class="mb-3">
                        <label for="rzpOrderId" class="form-label small fw-semibold">Razorpay Order ID</label>
                        <input
                            type="text"
                            id="rzpOrderId"
                            name="razorpay_order_id"
                            value="{{ old('razorpay_order_id', $order->payment?->razorpay_order_id) }}"
                            class="form-control @error('razorpay_order_id') is-invalid @enderror"
                            placeholder="order_XXXXXXXXXXXXXX"
                            required
                        >
                        @error('razorpay_order_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="rzpPaymentId" class="form-label small fw-semibold">Razorpay Payment ID</label>
                        <input
                            type="text"
                            id="rzpPaymentId"
                            name="razorpay_payment_id"
                            value="{{ old('razorpay_payment_id', $order->payment?->razorpay_payment_id) }}"
                            class="form-control @error('razorpay_payment_id') is-invalid @enderror"
                            placeholder="pay_XXXXXXXXXXXXXX"
                            required
                        >
                        @error('razorpay_payment_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-4">
                        <label for="rzpSignature" class="form-label small fw-semibold">Razorpay Signature</label>
                        <input
                            type="text"
                            id="rzpSignature"
                            name="razorpay_signature"
                            value="{{ old('razorpay_signature') }}"
                            class="form-control @error('razorpay_signature') is-invalid @enderror"
                            placeholder="64-character HMAC-SHA256 signature"
                            required
                        >
                        @error('razorpay_signature') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="d-flex flex-wrap gap-2 justify-content-between">
                        <a href="{{ route('store.account.orders.show', $order) }}" class="btn btn-light border">
                            Pay Later / View Order
                        </a>
                        <button type="submit" class="btn btn-outline-success fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i> Verify &amp; Confirm Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@if ($razorpayKeyId)
    @push('scripts')
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('launchRazorpayBtn');
        const form = document.getElementById('razorpayVerifyForm');
        if (!btn || !form || typeof Razorpay === 'undefined') return;

        btn.addEventListener('click', () => {
            const options = {
                key: @json($razorpayKeyId),
                amount: {{ (int) round((float) $order->total_amount * 100) }},
                currency: 'INR',
                name: @json($siteSettings['site_name'] ?? 'FreshMart Smart Grocery'),
                description: @json('Order #' . $order->order_number),
                prefill: {
                    name: @json(Auth::guard('web')->user()?->name ?? ''),
                    email: @json(Auth::guard('web')->user()?->email ?? ''),
                    contact: @json(Auth::guard('web')->user()?->phone ?? '')
                },
                theme: { color: '#16a34a' },
                handler: function (response) {
                    document.getElementById('rzpOrderId').value = response.razorpay_order_id || @json('order_' . $order->order_number);
                    document.getElementById('rzpPaymentId').value = response.razorpay_payment_id || '';
                    document.getElementById('rzpSignature').value = response.razorpay_signature || '';
                    form.submit();
                }
            };
            const rzp = new Razorpay(options);
            rzp.open();
        });
    });
    </script>
    @endpush
@endif
