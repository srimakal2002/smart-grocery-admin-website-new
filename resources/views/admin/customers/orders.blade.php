@extends('admin.layouts.app')

@section('title', 'Order History - '.$customer->name)
@section('page_title', 'Customer Order History')
@section('page_subtitle', 'Complete order log for '.$customer->name)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Orders for {{ $customer->name }}</h4>
            <div class="small text-muted">
                Customer #{{ $customer->id }} &middot; {{ $customer->email }} &middot;
                Total Spent: <strong class="text-success">{{ $currencySymbol }}{{ number_format($totalSpent, 2) }}</strong>
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-person me-1"></i> Customer Details
            </a>
            <a href="{{ route('admin.customers.index') }}" class="btn btn-light border btn-sm">
                <i class="bi bi-arrow-left me-1"></i> All Customers
            </a>
        </div>
    </div>

    <!-- Search & Status Filter -->
    <div class="card card-clean p-3 mb-4">
        <form method="GET" action="{{ route('admin.customers.orders', $customer) }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        class="form-control border-start-0"
                        placeholder="Search by Order ID (e.g. ORD-1001)..."
                    >
                </div>
            </div>

            <div class="col-6 col-md-3">
                <select name="order_status" class="form-select" aria-label="Filter by order status">
                    <option value="all" {{ $filters['order_status'] === 'all' ? 'selected' : '' }}>All Order Statuses</option>
                    @foreach ($validStatuses as $statusOption)
                        <option value="{{ $statusOption }}" {{ $filters['order_status'] === $statusOption ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $statusOption)) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-emerald px-3">Filter</button>
                @if ($filters['search'] !== '' || $filters['order_status'] !== 'all')
                    <a href="{{ route('admin.customers.orders', $customer) }}" class="btn btn-light border">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Order History Table -->
    <div class="card card-clean overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover table-clean mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Order ID</th>
                        <th>Order Date</th>
                        <th>Ordered Products</th>
                        <th>Total Amount</th>
                        <th>Payment Method</th>
                        <th>Payment Status</th>
                        <th>Order Status</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td class="ps-4 fw-semibold text-success">#{{ $order->order_number }}</td>
                            <td class="text-muted small">{{ optional($order->ordered_at)->format('d M Y, h:i A') }}</td>
                            <td>
                                <ul class="list-unstyled mb-0 small">
                                    @foreach ($order->items as $item)
                                        <li>
                                            <span class="fw-medium">{{ $item->product_name }}</span>
                                            <span class="text-muted">&times; {{ $item->quantity }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                            <td class="fw-semibold">{{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}</td>
                            <td>
                                <span class="badge bg-light text-dark border text-uppercase">{{ $order->payment_method }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $order->payment_status_badge_class }}">
                                    {{ ucfirst((string) $order->payment_status) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $order->status_badge_class }}">
                                    {{ $order->status_label }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                @if (Route::has('admin.orders.show'))
                                    <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-eye me-1"></i>View Details
                                    </a>
                                @else
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-success"
                                        data-bs-toggle="modal"
                                        data-bs-target="#customerOrderDetailModal-{{ $order->id }}"
                                    >
                                        <i class="bi bi-eye me-1"></i>View Details
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-receipt fs-2 d-block mb-2 text-success opacity-50"></i>
                                <div class="fw-semibold text-dark mb-1">No orders found</div>
                                <p class="small mb-0">No orders matched your filter criteria for this customer.</p>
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

    @foreach ($orders as $order)
        @include('admin.customers._order_modal', ['order' => $order, 'currencySymbol' => $currencySymbol])
    @endforeach
@endsection
