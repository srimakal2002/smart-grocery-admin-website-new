@extends('admin.layouts.app')

@section('title', 'Customer Details - '.$customer->name)
@section('page_title', 'Customer Details')
@section('page_subtitle', 'Profile overview, saved delivery addresses, and recent orders')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">{{ $customer->name }}</h4>
            <div class="small text-muted">
                Customer ID: <strong class="text-dark">#{{ $customer->id }}</strong>
                &middot; Joined {{ optional($customer->created_at)->format('d M Y, h:i A') }}
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.customers.orders', $customer) }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-receipt me-1"></i> Full Order History
            </a>
            <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-emerald btn-sm">
                <i class="bi bi-pencil-square me-1"></i> Edit Info
            </a>
            <button type="button"
                    class="btn btn-sm {{ $customer->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                    data-confirm-form="#toggle-customer-show"
                    data-confirm-message="{{ $customer->is_active ? 'Deactivate' : 'Activate' }} customer account for &quot;{{ $customer->name }}&quot;?"
                    data-confirm-btn-class="btn {{ $customer->is_active ? 'btn-danger' : 'btn-emerald' }}"
                    data-confirm-btn-text="{{ $customer->is_active ? 'Deactivate' : 'Activate' }}">
                <i class="bi {{ $customer->is_active ? 'bi-person-slash' : 'bi-person-check' }} me-1"></i>
                {{ $customer->is_active ? 'Deactivate' : 'Activate' }}
            </button>
            <a href="{{ route('admin.customers.index') }}" class="btn btn-light border btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <form id="toggle-customer-show" method="POST" action="{{ route('admin.customers.toggle-status', $customer) }}" class="d-none">
        @csrf
        @method('PATCH')
    </form>

    <!-- Summary KPI Row -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card card-clean p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Total Orders</span>
                        <h4 class="fw-bold mb-0 mt-1">{{ number_format($totalOrders) }}</h4>
                    </div>
                    <span class="kpi-icon bg-primary-subtle text-primary">
                        <i class="bi bi-bag-check"></i>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card card-clean p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Total Amount Spent</span>
                        <h4 class="fw-bold mb-0 mt-1 text-success">{{ $currencySymbol }}{{ number_format($totalSpent, 2) }}</h4>
                    </div>
                    <span class="kpi-icon bg-success-subtle text-success">
                        <i class="bi bi-wallet2"></i>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card card-clean p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Saved Delivery Addresses</span>
                        <h4 class="fw-bold mb-0 mt-1">{{ $customer->addresses->count() }}</h4>
                    </div>
                    <span class="kpi-icon bg-info-subtle text-info-emphasis">
                        <i class="bi bi-geo-alt"></i>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Customer Profile Info -->
        <div class="col-12 col-lg-5">
            <div class="card card-clean p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h6 class="fw-bold mb-0">Account Information</h6>
                    @if ($customer->is_active)
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                    @else
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Inactive</span>
                    @endif
                </div>

                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted mb-2">Customer ID</dt>
                    <dd class="col-7 fw-semibold mb-2">#{{ $customer->id }}</dd>

                    <dt class="col-5 text-muted mb-2">Full Name</dt>
                    <dd class="col-7 fw-semibold mb-2">{{ $customer->name }}</dd>

                    <dt class="col-5 text-muted mb-2">Email Address</dt>
                    <dd class="col-7 mb-2">{{ $customer->email }}</dd>

                    <dt class="col-5 text-muted mb-2">Phone Number</dt>
                    <dd class="col-7 mb-2">{{ $customer->phone ?: 'Not provided' }}</dd>

                    <dt class="col-5 text-muted mb-2">Registration Date</dt>
                    <dd class="col-7 mb-2">{{ optional($customer->created_at)->format('d M Y, h:i A') }}</dd>

                    <dt class="col-5 text-muted mb-0">Account Status</dt>
                    <dd class="col-7 mb-0">{{ $customer->is_active ? 'Active' : 'Deactivated' }}</dd>
                </dl>
            </div>
        </div>

        <!-- Delivery Addresses -->
        <div class="col-12 col-lg-7">
            <div class="card card-clean p-4 h-100">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Delivery Addresses</h6>

                @if ($customer->addresses->isNotEmpty())
                    <div class="row g-3">
                        @foreach ($customer->addresses as $address)
                            <div class="col-12 col-md-6">
                                <div class="border rounded-3 p-3 h-100 bg-light">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold small text-dark">
                                            <i class="bi bi-geo-alt-fill text-success me-1"></i>{{ $address->label }}
                                        </span>
                                        @if ($address->is_default)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Default</span>
                                        @endif
                                    </div>
                                    <div class="small fw-semibold">{{ $address->recipient_name }}</div>
                                    <div class="small text-muted mb-1">{{ $address->phone }}</div>
                                    <div class="small text-muted">{{ $address->formatted_address }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-4 text-muted small">
                        <i class="bi bi-geo-alt fs-2 d-block mb-2 opacity-50"></i>
                        No saved delivery addresses for this customer yet.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="card card-clean overflow-hidden">
        <div class="p-3 p-md-4 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold mb-0">Recent Orders</h6>
                <small class="text-muted">Latest 5 orders placed by {{ $customer->name }}</small>
            </div>
            <a href="{{ route('admin.customers.orders', $customer) }}" class="btn btn-sm btn-outline-success">
                View All ({{ $totalOrders }})
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-clean mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Order ID</th>
                        <th>Order Date</th>
                        <th>Ordered Products</th>
                        <th>Total Amount</th>
                        <th>Payment</th>
                        <th>Order Status</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentOrders as $order)
                        <tr>
                            <td class="ps-4 fw-semibold text-success">#{{ $order->order_number }}</td>
                            <td class="text-muted small">{{ optional($order->ordered_at)->format('d M Y, h:i A') }}</td>
                            <td class="small">
                                {{ $order->items->map(fn ($item) => $item->product_name.' × '.$item->quantity)->take(2)->implode(', ') ?: '—' }}
                                @if ($order->items->count() > 2)
                                    <span class="text-muted">+{{ $order->items->count() - 2 }} more</span>
                                @endif
                            </td>
                            <td class="fw-semibold">{{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}</td>
                            <td>
                                <span class="badge bg-light text-dark border text-uppercase">{{ $order->payment_method }}</span>
                                <span class="badge {{ $order->payment_status_badge_class }}">{{ ucfirst((string) $order->payment_status) }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $order->status_badge_class }}">{{ $order->status_label }}</span>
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
                            <td colspan="7" class="text-center py-4 text-muted small">
                                This customer has not placed any orders yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @foreach ($recentOrders as $order)
        @include('admin.customers._order_modal', ['order' => $order, 'currencySymbol' => $currencySymbol])
    @endforeach
@endsection
