@extends('admin.layouts.app')

@section('title', 'Order Management')
@section('page_title', 'Order Management')
@section('page_subtitle', 'Track customer orders, fulfillment statuses, payments, and invoices')

@section('content')
    <!-- Header & Quick Stats -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Customer Orders</h4>
            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                <span>Total: <strong class="text-dark">{{ $stats['total'] }}</strong></span>
                <span>&middot;</span>
                <span class="text-warning-emphasis">Pending: <strong>{{ $stats['pending'] }}</strong></span>
                <span>&middot;</span>
                <span class="text-primary">In Progress: <strong>{{ $stats['active'] }}</strong></span>
                <span>&middot;</span>
                <span class="text-success">Delivered: <strong>{{ $stats['delivered'] }}</strong></span>
                <span>&middot;</span>
                <span class="text-danger">Cancelled: <strong>{{ $stats['cancelled'] }}</strong></span>
            </div>
        </div>
    </div>

    <!-- Search & Multi-Filter Bar -->
    <div class="card card-clean p-3 mb-4">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-lg-3">
                <label for="search" class="form-label small fw-semibold text-muted mb-1">Search</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="search"
                        id="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        class="form-control border-start-0"
                        placeholder="Order ID, #Number, or customer..."
                    >
                </div>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="date_from" class="form-label small fw-semibold text-muted mb-1">From Date</label>
                <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] }}" class="form-control form-control-sm">
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="date_to" class="form-label small fw-semibold text-muted mb-1">To Date</label>
                <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] }}" class="form-control form-control-sm">
            </div>

            <div class="col-6 col-md-3 col-lg-1">
                <label for="payment_method" class="form-label small fw-semibold text-muted mb-1">Method</label>
                <select id="payment_method" name="payment_method" class="form-select form-select-sm">
                    <option value="all" {{ $filters['payment_method'] === 'all' ? 'selected' : '' }}>All</option>
                    <option value="cod" {{ $filters['payment_method'] === 'cod' ? 'selected' : '' }}>COD</option>
                    <option value="razorpay" {{ $filters['payment_method'] === 'razorpay' ? 'selected' : '' }}>Razorpay</option>
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="payment_status" class="form-label small fw-semibold text-muted mb-1">Payment Status</label>
                <select id="payment_status" name="payment_status" class="form-select form-select-sm">
                    <option value="all" {{ $filters['payment_status'] === 'all' ? 'selected' : '' }}>All Payments</option>
                    <option value="pending" {{ $filters['payment_status'] === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="paid" {{ $filters['payment_status'] === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="failed" {{ $filters['payment_status'] === 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="refunded" {{ $filters['payment_status'] === 'refunded' ? 'selected' : '' }}>Refunded</option>
                </select>
            </div>

            <div class="col-12 col-md-4 col-lg-2">
                <label for="order_status" class="form-label small fw-semibold text-muted mb-1">Order Status</label>
                <select id="order_status" name="order_status" class="form-select form-select-sm">
                    <option value="all" {{ $filters['order_status'] === 'all' ? 'selected' : '' }}>All Statuses</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption }}" {{ $filters['order_status'] === $statusOption ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $statusOption)) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 d-flex gap-2 mt-2">
                <button type="submit" class="btn btn-emerald btn-sm px-3">
                    <i class="bi bi-funnel me-1"></i> Apply Filters
                </button>
                @if (
                    $filters['search'] !== '' ||
                    $filters['date_from'] !== '' ||
                    $filters['date_to'] !== '' ||
                    $filters['payment_method'] !== 'all' ||
                    $filters['payment_status'] !== 'all' ||
                    $filters['order_status'] !== 'all'
                )
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-light border btn-sm">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Orders Table -->
    <div class="card card-clean overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover table-clean mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Order ID</th>
                        <th>Customer</th>
                        <th>Order Date</th>
                        <th>Items</th>
                        <th>Grand Total</th>
                        <th>Payment</th>
                        <th>Order Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td class="ps-4">
                                <a href="{{ route('admin.orders.show', $order) }}" class="fw-bold text-success text-decoration-none">
                                    #{{ $order->order_number }}
                                </a>
                                <div class="small text-muted">ID: {{ $order->id }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $order->user?->name ?? 'Guest Customer' }}</div>
                                <small class="text-muted">{{ $order->user?->email }}</small>
                            </td>
                            <td class="text-muted small">
                                {{ optional($order->ordered_at)->format('d M Y, h:i A') }}
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ $order->items_count }} {{ Str::plural('item', $order->items_count) }}
                                </span>
                            </td>
                            <td class="fw-bold">
                                {{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1 align-items-start">
                                    <span class="badge bg-light text-dark border text-uppercase">{{ $order->payment_method }}</span>
                                    <span class="badge {{ $order->payment_status_badge_class }}">{{ ucfirst((string) $order->payment_status) }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $order->status_badge_class }}">
                                    {{ $order->status_label }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('admin.orders.show', $order) }}"
                                       class="btn btn-sm btn-outline-success"
                                       title="View Order Details">
                                        <i class="bi bi-eye me-1"></i>Details
                                    </a>
                                    <a href="{{ route('admin.orders.invoice', $order) }}"
                                       class="btn btn-sm btn-light border"
                                       title="View & Print Invoice">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-cart-x fs-2 d-block mb-2 text-success opacity-50"></i>
                                <div class="fw-semibold text-dark mb-1">No orders found</div>
                                <p class="small mb-0">Try adjusting your search or filter criteria.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="px-4 py-3 border-top bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Showing {{ $orders->firstItem() }} to {{ $orders->lastItem() }} of {{ $orders->total() }} orders
                </div>
                <div>
                    {{ $orders->links() }}
                </div>
            </div>
        @endif
    </div>
@endsection
