@extends('store.layouts.app')

@section('title', 'Order Confirmed')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="card-store p-4 p-lg-5">
                <div class="text-center mb-4">
                    <span class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                        <i class="bi bi-check2-circle fs-1"></i>
                    </span>
                    <h3 class="fw-bold mb-1">Order Placed Successfully!</h3>
                    <p class="text-muted small mb-0">Order Reference: <strong class="text-dark">#{{ $order->order_number }}</strong></p>
                </div>

                <div class="border rounded-3 p-3 bg-light mb-4 small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Subtotal</span>
                        <span>{{ $currencySymbol }}{{ number_format((float) $order->subtotal, 2) }}</span>
                    </div>
                    @if ((float) $order->discount_amount > 0)
                        <div class="d-flex justify-content-between mb-1 text-success fw-semibold">
                            <span>Coupon Discount {{ $order->coupon ? '(' . $order->coupon->code . ')' : '' }}</span>
                            <span>-{{ $currencySymbol }}{{ number_format((float) $order->discount_amount, 2) }}</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Delivery Charge</span>
                        <span>{{ $currencySymbol }}{{ number_format((float) $order->delivery_charge, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between pt-2 border-top fw-bold fs-6">
                        <span>Total Amount</span>
                        <span class="text-success">{{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}</span>
                    </div>
                </div>

                <h6 class="fw-bold mb-2">Ordered Items</h6>
                <ul class="list-group list-group-flush mb-4">
                    @foreach ($order->items as $item)
                        <li class="list-group-item px-0 d-flex justify-content-between small">
                            <span>{{ $item->product_name }} &times; {{ $item->quantity }}</span>
                            <span class="fw-semibold">{{ $currencySymbol }}{{ number_format((float) $item->total_price, 2) }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ route('store.account.orders.show', $order) }}" class="btn btn-emerald">
                        <i class="bi bi-receipt me-1"></i> View Order Details
                    </a>
                    <a href="{{ route('store.catalog.index') }}" class="btn btn-outline-success">
                        Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
