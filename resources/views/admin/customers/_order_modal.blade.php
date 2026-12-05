<div class="modal fade" id="customerOrderDetailModal-{{ $order->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success-subtle border-bottom-0">
                <h5 class="modal-title fw-bold text-success">
                    <i class="bi bi-receipt me-2"></i>Order #{{ $order->order_number }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3 small">
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 bg-light h-100">
                            <div class="fw-bold text-muted text-uppercase mb-2" style="font-size: 0.72rem;">Order Summary</div>
                            <div><strong>Date:</strong> {{ optional($order->ordered_at)->format('d M Y, h:i A') }}</div>
                            <div><strong>Order Status:</strong> <span class="badge {{ $order->status_badge_class }}">{{ $order->status_label }}</span></div>
                            <div><strong>Payment Method:</strong> {{ strtoupper((string) $order->payment_method) }}</div>
                            <div><strong>Payment Status:</strong> <span class="badge {{ $order->payment_status_badge_class }}">{{ ucfirst((string) $order->payment_status) }}</span></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 bg-light h-100">
                            <div class="fw-bold text-muted text-uppercase mb-2" style="font-size: 0.72rem;">Shipping Snapshot</div>
                            @php
                                $snapshot = is_array($order->shipping_address_snapshot) ? $order->shipping_address_snapshot : [];
                            @endphp
                            @if (! empty($snapshot))
                                <div>{{ implode(', ', array_filter(array_map(fn ($v) => is_scalar($v) ? (string) $v : '', $snapshot))) }}</div>
                            @else
                                <div class="text-muted">No shipping snapshot recorded.</div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="table-responsive border rounded-3">
                    <table class="table table-sm table-clean mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">Product</th>
                                <th>SKU</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end pe-3">Line Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="ps-3 fw-medium">{{ $item->product_name }}</td>
                                    <td><code class="small">{{ $item->sku }}</code></td>
                                    <td class="text-end">{{ $currencySymbol }}{{ number_format((float) $item->unit_price, 2) }}</td>
                                    <td class="text-center">{{ $item->quantity }}</td>
                                    <td class="text-end pe-3 fw-semibold">{{ $currencySymbol }}{{ number_format((float) $item->total_price, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-top bg-light small">
                            <tr>
                                <td colspan="4" class="text-end">Subtotal</td>
                                <td class="text-end pe-3">{{ $currencySymbol }}{{ number_format((float) $order->subtotal, 2) }}</td>
                            </tr>
                            @if ((float) $order->discount_amount > 0)
                                <tr>
                                    <td colspan="4" class="text-end text-success">Discount</td>
                                    <td class="text-end pe-3 text-success">-{{ $currencySymbol }}{{ number_format((float) $order->discount_amount, 2) }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td colspan="4" class="text-end">Delivery Charge</td>
                                <td class="text-end pe-3">{{ $currencySymbol }}{{ number_format((float) $order->delivery_charge, 2) }}</td>
                            </tr>
                            <tr class="fw-bold">
                                <td colspan="4" class="text-end">Total Amount</td>
                                <td class="text-end pe-3 text-success">{{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top-0">
                <button type="button" class="btn btn-emerald btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
