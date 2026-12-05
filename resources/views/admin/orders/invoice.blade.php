@extends('admin.layouts.app')

@section('title', 'Invoice #'.$order->order_number)
@section('page_title', 'Order Invoice')
@section('page_subtitle', 'Printable tax invoice for Order #'.$order->order_number)

@push('styles')
<style>
@media print {
    .admin-sidebar,
    .admin-topbar,
    footer,
    .no-print {
        display: none !important;
    }

    .admin-main,
    main {
        margin: 0 !important;
        padding: 0 !important;
        background: #fff !important;
    }

    .invoice-sheet {
        border: none !important;
        box-shadow: none !important;
    }
}
</style>
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Order
        </a>
        <div class="d-flex gap-2">
            <button type="button" onclick="window.print()" class="btn btn-outline-success btn-sm">
                <i class="bi bi-printer me-1"></i> Print Invoice
            </button>
            <a href="{{ route('admin.orders.invoice.download', $order) }}" class="btn btn-emerald btn-sm">
                <i class="bi bi-file-earmark-pdf me-1"></i> Download PDF
            </a>
        </div>
    </div>

    <div class="card card-clean invoice-sheet p-4 p-md-5 mx-auto" style="max-width: 880px;">
        <!-- Store & Invoice Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-4 pb-4 mb-4 border-bottom">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="brand-badge" style="width: 38px; height: 38px; font-size: 1.1rem;">
                        <i class="bi bi-basket2-fill"></i>
                    </span>
                    <h4 class="fw-bold mb-0 text-success">{{ $store['name'] }}</h4>
                </div>
                <div class="small text-muted">{{ $store['address'] }}</div>
                <div class="small text-muted">{{ $store['email'] }} &middot; {{ $store['phone'] }}</div>
            </div>

            <div class="text-md-end">
                <span class="badge bg-success-subtle text-success border border-success-subtle mb-2 px-3 py-2">INVOICE</span>
                <div class="small"><strong>Invoice No:</strong> INV-{{ $order->order_number }}</div>
                <div class="small"><strong>Order No:</strong> #{{ $order->order_number }}</div>
                <div class="small"><strong>Order Date:</strong> {{ optional($order->ordered_at)->format('d M Y') }}</div>
                <div class="small"><strong>Invoice Date:</strong> {{ $invoiceDate->format('d M Y') }}</div>
            </div>
        </div>

        <!-- Customer & Payment Metadata -->
        <div class="row g-4 mb-4 small">
            <div class="col-md-6">
                <div class="text-uppercase fw-bold text-muted mb-2" style="font-size: 0.72rem;">Billed &amp; Shipped To</div>
                <div class="fw-bold text-dark">{{ $order->user?->name ?? 'Guest Customer' }}</div>
                <div class="text-muted">{{ $order->user?->email }}</div>
                @if ($order->user?->phone || ! empty($order->shipping_address_snapshot['phone']))
                    <div class="text-muted">{{ $order->user?->phone ?? $order->shipping_address_snapshot['phone'] }}</div>
                @endif
                <div class="text-muted mt-1">{{ $order->formatted_shipping_address ?: 'No delivery address recorded.' }}</div>
            </div>

            <div class="col-md-6 text-md-end">
                <div class="text-uppercase fw-bold text-muted mb-2" style="font-size: 0.72rem;">Payment Details</div>
                <div><strong>Method:</strong> {{ strtoupper((string) $order->payment_method) }}</div>
                <div><strong>Payment Status:</strong> {{ ucfirst((string) $order->payment_status) }}</div>
                <div><strong>Order Status:</strong> {{ $order->status_label }}</div>
                @if ($order->payment?->transaction_id)
                    <div><strong>Transaction ID:</strong> {{ $order->payment->transaction_id }}</div>
                @endif
            </div>
        </div>

        <!-- Line Items Table -->
        <div class="table-responsive border rounded-3 mb-4">
            <table class="table table-clean mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">#</th>
                        <th>Item Description</th>
                        <th>SKU</th>
                        <th class="text-end">Unit Price</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end pe-3">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $idx => $item)
                        <tr>
                            <td class="ps-3 text-muted">{{ $idx + 1 }}</td>
                            <td class="fw-semibold">{{ $item->product_name }}</td>
                            <td><code class="small">{{ $item->sku }}</code></td>
                            <td class="text-end">{{ $store['currency_symbol'] }}{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="text-center">{{ $item->quantity }}</td>
                            <td class="text-end pe-3 fw-semibold">{{ $store['currency_symbol'] }}{{ number_format((float) $item->total_price, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Totals Summary -->
        <div class="row justify-content-end">
            <div class="col-12 col-md-6 col-lg-5">
                <table class="table table-sm table-borderless small mb-0">
                    <tr>
                        <td class="text-muted">Subtotal</td>
                        <td class="text-end fw-semibold">{{ $store['currency_symbol'] }}{{ number_format((float) $order->subtotal, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">
                            Discount
                            @if ($order->coupon)
                                ({{ $order->coupon->code }})
                            @endif
                        </td>
                        <td class="text-end text-success fw-semibold">-{{ $store['currency_symbol'] }}{{ number_format((float) $order->discount_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Delivery Charges</td>
                        <td class="text-end fw-semibold">{{ $store['currency_symbol'] }}{{ number_format((float) $order->delivery_charge, 2) }}</td>
                    </tr>
                    <tr class="border-top fs-6 fw-bold">
                        <td class="pt-2">Grand Total</td>
                        <td class="pt-2 text-end text-success">{{ $store['currency_symbol'] }}{{ number_format((float) $order->total_amount, 2) }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="border-top mt-4 pt-3 text-center text-muted small">
            Thank you for shopping with {{ $store['name'] }}!
        </div>
    </div>
@endsection
