@extends('store.layouts.app')

@section('title', 'Order #' . $order->order_number)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-1">Order #{{ $order->order_number }}</h3>
            <p class="text-muted small mb-0">Placed on {{ $order->ordered_at?->format('d M Y, h:i A') }}</p>
        </div>
        <div class="d-flex gap-2">
            @if ($order->payment_method === 'razorpay' && $order->payment_status !== 'paid' && $order->order_status !== 'cancelled')
                <a href="{{ route('store.checkout.razorpay', $order) }}" class="btn btn-emerald btn-sm fw-semibold">
                    <i class="bi bi-credit-card me-1"></i> Complete Razorpay Payment
                </a>
            @endif
            <a href="{{ route('store.account.orders') }}" class="btn btn-light border btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Orders
            </a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <div class="card-store overflow-hidden mb-4">
                <div class="p-3 bg-light border-bottom fw-bold small text-uppercase text-muted">
                    Ordered Products
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-3">
                                            @if ($item->product?->primary_image_url)
                                                <img src="{{ $item->product->primary_image_url }}" alt="{{ $item->product_name }}"
                                                     class="rounded border object-fit-cover" style="width: 48px; height: 48px;">
                                            @else
                                                <div class="rounded bg-success-subtle text-success d-flex align-items-center justify-content-center border border-success-subtle"
                                                     style="width: 48px; height: 48px;">
                                                    <i class="bi bi-box-seam"></i>
                                                </div>
                                            @endif
                                            <div>
                                                <div class="fw-semibold">{{ $item->product_name }}</div>
                                                <div class="small text-muted">SKU: {{ $item->sku }} &bull; Qty: {{ $item->quantity }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small text-muted text-end">
                                        {{ $currencySymbol }}{{ number_format((float) $item->unit_price, 2) }} &times; {{ $item->quantity }}
                                    </td>
                                    <td class="fw-semibold text-end pe-4">
                                        {{ $currencySymbol }}{{ number_format((float) $item->total_price, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-store p-4">
                <h6 class="fw-bold mb-2">Delivery Address</h6>
                @php($addr = $order->shipping_address_snapshot ?? [])
                <div class="small">
                    <div class="fw-semibold">{{ $addr['recipient_name'] ?? $order->user?->name }}</div>
                    @if (!empty($addr['phone']))
                        <div class="text-muted">Phone: {{ $addr['phone'] }}</div>
                    @endif
                    <div class="text-muted">{{ $order->formatted_shipping_address }}</div>
                    @if (filled($order->notes))
                        <div class="mt-2 p-2 bg-light rounded border">
                            <strong>Notes:</strong> {{ $order->notes }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card-store p-4 mb-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Status &amp; Payment</h6>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Order Status</span>
                    <span class="badge {{ $order->status_badge_class }}">{{ $order->status_label }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Payment Method</span>
                    <span class="fw-semibold text-uppercase">{{ $order->payment_method }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Payment Status</span>
                    <span class="badge {{ $order->payment_status_badge_class }}">{{ ucfirst((string) $order->payment_status) }}</span>
                </div>
                @if ($order->payment?->transaction_id)
                    <div class="d-flex justify-content-between small">
                        <span class="text-muted">Transaction ID</span>
                        <span class="font-monospace">{{ $order->payment->transaction_id }}</span>
                    </div>
                @endif
            </div>

            <div class="card-store p-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Amount Breakdown</h6>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Subtotal</span>
                    <span>{{ $currencySymbol }}{{ number_format((float) $order->subtotal, 2) }}</span>
                </div>
                @if ((float) $order->discount_amount > 0)
                    <div class="d-flex justify-content-between mb-2 small text-success fw-semibold">
                        <span>Discount {{ $order->coupon ? '(' . $order->coupon->code . ')' : '' }}</span>
                        <span>-{{ $currencySymbol }}{{ number_format((float) $order->discount_amount, 2) }}</span>
                    </div>
                @endif
                <div class="d-flex justify-content-between mb-3 small">
                    <span class="text-muted">Delivery Charge</span>
                    <span>{{ $currencySymbol }}{{ number_format((float) $order->delivery_charge, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between pt-3 border-top fw-bold">
                    <span>Grand Total</span>
                    <span class="text-success fs-5">{{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}</span>
                </div>
            </div>
        </div>
    </div>
@endsection
