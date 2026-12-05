<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #{{ $order->order_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 12px; margin: 24px; }
        .header { width: 100%; border-bottom: 2px solid #15803d; padding-bottom: 14px; margin-bottom: 18px; }
        .brand { color: #15803d; font-size: 20px; font-weight: bold; }
        .muted { color: #64748b; }
        .grid { width: 100%; margin-bottom: 18px; }
        .grid td { vertical-align: top; width: 50%; }
        .items { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .items th { background: #ecfdf5; color: #14532d; text-align: left; padding: 8px; border-bottom: 1px solid #cbd5e1; font-size: 11px; }
        .items td { padding: 8px; border-bottom: 1px solid #e2e8f0; }
        .text-right { text-align: right; }
        .totals { width: 42%; margin-left: auto; border-collapse: collapse; }
        .totals td { padding: 5px 8px; }
        .grand { border-top: 2px solid #15803d; font-weight: bold; font-size: 14px; color: #15803d; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <div class="brand">{{ $store['name'] }}</div>
                <div class="muted">{{ $store['address'] }}</div>
                <div class="muted">{{ $store['email'] }} | {{ $store['phone'] }}</div>
            </td>
            <td class="text-right">
                <div style="font-size: 16px; font-weight: bold;">INVOICE</div>
                <div><strong>Invoice #:</strong> INV-{{ $order->order_number }}</div>
                <div><strong>Order #:</strong> {{ $order->order_number }}</div>
                <div><strong>Invoice Date:</strong> {{ $invoiceDate->format('d M Y') }}</div>
            </td>
        </tr>
    </table>

    <table class="grid">
        <tr>
            <td>
                <div class="muted" style="font-weight: bold; margin-bottom: 4px;">BILLED TO</div>
                <div><strong>{{ $order->user?->name ?? 'Guest Customer' }}</strong></div>
                <div>{{ $order->user?->email }}</div>
                <div>{{ $order->user?->phone ?? ($order->shipping_address_snapshot['phone'] ?? '') }}</div>
                <div class="muted">{{ $order->formatted_shipping_address }}</div>
            </td>
            <td class="text-right">
                <div class="muted" style="font-weight: bold; margin-bottom: 4px;">PAYMENT &amp; STATUS</div>
                <div><strong>Method:</strong> {{ strtoupper((string) $order->payment_method) }}</div>
                <div><strong>Payment Status:</strong> {{ ucfirst((string) $order->payment_status) }}</div>
                <div><strong>Order Status:</strong> {{ $order->status_label }}</div>
                @if ($order->payment?->transaction_id)
                    <div><strong>Txn ID:</strong> {{ $order->payment->transaction_id }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>SKU</th>
                <th class="text-right">Unit Price</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->sku }}</td>
                    <td class="text-right">{{ $store['currency_symbol'] }}{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="text-right">{{ $item->quantity }}</td>
                    <td class="text-right">{{ $store['currency_symbol'] }}{{ number_format((float) $item->total_price, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="muted">Subtotal</td>
            <td class="text-right">{{ $store['currency_symbol'] }}{{ number_format((float) $order->subtotal, 2) }}</td>
        </tr>
        <tr>
            <td class="muted">Discount</td>
            <td class="text-right">-{{ $store['currency_symbol'] }}{{ number_format((float) $order->discount_amount, 2) }}</td>
        </tr>
        <tr>
            <td class="muted">Delivery Charges</td>
            <td class="text-right">{{ $store['currency_symbol'] }}{{ number_format((float) $order->delivery_charge, 2) }}</td>
        </tr>
        <tr class="grand">
            <td>Grand Total</td>
            <td class="text-right">{{ $store['currency_symbol'] }}{{ number_format((float) $order->total_amount, 2) }}</td>
        </tr>
    </table>
</body>
</html>
