@extends('admin.layouts.app')

@section('title', 'Payment Management')
@section('page_title', 'Payment Management')
@section('page_subtitle', 'Track Razorpay transactions, Cash on Delivery collections, and refunds')

@section('content')
    <!-- Header & Summary Metrics -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Payment Transactions</h4>
            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                <span>Total: <strong class="text-dark">{{ $stats['totalCount'] }}</strong></span>
                <span>&middot;</span>
                <span class="text-success">Collected: <strong>{{ $currencySymbol }}{{ number_format($stats['paidAmount'], 2) }}</strong></span>
                <span>&middot;</span>
                <span class="text-warning-emphasis">Pending/Processing: <strong>{{ $stats['pendingCount'] }}</strong></span>
                <span>&middot;</span>
                <span class="text-danger">Failed: <strong>{{ $stats['failedCount'] }}</strong></span>
                <span>&middot;</span>
                <span class="text-info-emphasis">Refunded: <strong>{{ $stats['refundedCount'] }}</strong></span>
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('admin.payments.index', ['refund_eligible' => 1]) }}"
               class="btn btn-sm {{ $filters['refund_eligible'] ? 'btn-emerald' : 'btn-outline-success' }}">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Refund Eligible
            </a>
            <a href="{{ route('admin.payments.index', ['payment_method' => 'cod', 'status' => 'pending']) }}"
               class="btn btn-sm btn-light border">
                <i class="bi bi-cash-coin me-1"></i> Pending COD
            </a>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="card card-clean p-3 mb-4">
        <form method="GET" action="{{ route('admin.payments.index') }}" class="row g-2 align-items-end">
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
                        placeholder="Transaction ID or Order #..."
                    >
                </div>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="payment_method" class="form-label small fw-semibold text-muted mb-1">Method</label>
                <select id="payment_method" name="payment_method" class="form-select form-select-sm">
                    <option value="all" {{ $filters['payment_method'] === 'all' ? 'selected' : '' }}>All Methods</option>
                    <option value="razorpay" {{ $filters['payment_method'] === 'razorpay' ? 'selected' : '' }}>Razorpay</option>
                    <option value="cod" {{ $filters['payment_method'] === 'cod' ? 'selected' : '' }}>Cash on Delivery</option>
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="status" class="form-label small fw-semibold text-muted mb-1">Status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>All Statuses</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption }}" {{ $filters['status'] === $statusOption ? 'selected' : '' }}>
                            {{ ucfirst($statusOption) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="date_from" class="form-label small fw-semibold text-muted mb-1">From Date</label>
                <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] }}" class="form-control form-control-sm">
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label for="date_to" class="form-label small fw-semibold text-muted mb-1">To Date</label>
                <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] }}" class="form-control form-control-sm">
            </div>

            <div class="col-12 col-lg-auto d-flex gap-2">
                <button type="submit" class="btn btn-emerald btn-sm px-3">Filter</button>
                @if (
                    $filters['search'] !== '' ||
                    $filters['payment_method'] !== 'all' ||
                    $filters['status'] !== 'all' ||
                    $filters['date_from'] !== '' ||
                    $filters['date_to'] !== '' ||
                    $filters['refund_eligible']
                )
                    <a href="{{ route('admin.payments.index') }}" class="btn btn-light border btn-sm">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Payments Table -->
    <div class="card card-clean overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover table-clean mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Payment ID</th>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Transaction ID</th>
                        <th>Method</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Payment Date</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="ps-4 fw-semibold text-muted">#{{ $payment->id }}</td>
                            <td>
                                @if ($payment->order)
                                    <a href="{{ route('admin.orders.show', $payment->order) }}" class="fw-bold text-success text-decoration-none">
                                        #{{ $payment->order->order_number }}
                                    </a>
                                    <div class="small text-muted">Order ID: {{ $payment->order->id }}</div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $payment->user?->name ?? 'Guest' }}</div>
                                <small class="text-muted">{{ $payment->user?->email }}</small>
                            </td>
                            <td>
                                @if ($payment->transaction_id)
                                    <code class="small bg-light px-2 py-1 rounded border">{{ $payment->transaction_id }}</code>
                                @else
                                    <span class="text-muted small">Pending</span>
                                @endif
                                @if ($payment->refund_transaction_id)
                                    <div class="small text-info-emphasis mt-1">
                                        Refund: <code>{{ $payment->refund_transaction_id }}</code>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border text-uppercase">
                                    {{ $payment->payment_method }}
                                </span>
                            </td>
                            <td class="fw-bold">
                                {{ $currencySymbol }}{{ number_format((float) $payment->amount, 2) }}
                            </td>
                            <td>
                                <span class="badge {{ $payment->status_badge_class }}">
                                    {{ ucfirst((string) $payment->status) }}
                                </span>
                            </td>
                            <td class="text-muted small">
                                {{ optional($payment->paid_at ?? $payment->created_at)->format('d M Y, h:i A') }}
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('admin.payments.show', $payment) }}"
                                       class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-eye me-1"></i>Details
                                    </a>

                                    @if ($payment->canCollectCod())
                                        <button type="button"
                                                class="btn btn-sm btn-emerald"
                                                title="Mark COD Collected"
                                                data-confirm-form="#collect-cod-{{ $payment->id }}"
                                                data-confirm-message="Confirm Cash on Delivery collection of {{ $currencySymbol }}{{ number_format((float) $payment->amount, 2) }} for Order #{{ $payment->order?->order_number }}?"
                                                data-confirm-btn-class="btn btn-emerald"
                                                data-confirm-btn-text="Mark Collected">
                                            <i class="bi bi-cash-coin"></i>
                                        </button>

                                        <form id="collect-cod-{{ $payment->id }}"
                                              method="POST"
                                              action="{{ route('admin.payments.collect-cod', $payment) }}"
                                              class="d-none">
                                            @csrf
                                            @method('PATCH')
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-credit-card fs-2 d-block mb-2 text-success opacity-50"></i>
                                <div class="fw-semibold text-dark mb-1">No payment transactions found</div>
                                <p class="small mb-0">Adjust your filters or wait for customer transactions.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($payments->hasPages())
            <div class="px-4 py-3 border-top bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Showing {{ $payments->firstItem() }} to {{ $payments->lastItem() }} of {{ $payments->total() }} payments
                </div>
                <div>
                    {{ $payments->links() }}
                </div>
            </div>
        @endif
    </div>
@endsection
