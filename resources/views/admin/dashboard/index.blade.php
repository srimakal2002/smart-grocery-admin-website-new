@extends('admin.layouts.app')

@section('title', 'Admin Dashboard')
@section('page_title', 'Dashboard Overview')
@section('page_subtitle', 'Real-time store metrics, revenue trends, and recent orders')

@section('content')
    <!-- Welcome Banner -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">{{ $siteName }} Analytics</h4>
            <p class="text-muted small mb-0">
                Monitoring sales performance, inventory health, and customer orders as of {{ now()->format('d M Y, h:i A') }}.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.dashboard') }}" class="btn btn-light border btn-sm fw-semibold">
                <i class="bi bi-arrow-clockwise me-1"></i> Refresh Metrics
            </a>
        </div>
    </div>

    <!-- 6 Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-4 col-xxl-2">
            <div class="card card-clean kpi-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Total Sales</span>
                        <h4 class="fw-bold mb-0 mt-1 text-dark">{{ $currencySymbol }}{{ number_format($metrics['totalSales'], 2) }}</h4>
                    </div>
                    <span class="kpi-icon bg-success-subtle text-success">
                        <i class="bi bi-currency-rupee"></i>
                    </span>
                </div>
                <div class="mt-3 small text-success fw-medium">
                    <i class="bi bi-graph-up-arrow me-1"></i>Net completed revenue
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-4 col-xxl-2">
            <div class="card card-clean kpi-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Total Orders</span>
                        <h4 class="fw-bold mb-0 mt-1 text-dark">{{ number_format($metrics['totalOrders']) }}</h4>
                    </div>
                    <span class="kpi-icon bg-primary-subtle text-primary">
                        <i class="bi bi-bag-check"></i>
                    </span>
                </div>
                <div class="mt-3 small text-muted">
                    All placed grocery orders
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-4 col-xxl-2">
            <div class="card card-clean kpi-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Total Products</span>
                        <h4 class="fw-bold mb-0 mt-1 text-dark">{{ number_format($metrics['totalProducts']) }}</h4>
                    </div>
                    <span class="kpi-icon bg-info-subtle text-info-emphasis">
                        <i class="bi bi-box-seam"></i>
                    </span>
                </div>
                <div class="mt-3 small text-muted">
                    Active &amp; draft catalog SKUs
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-4 col-xxl-2">
            <div class="card card-clean kpi-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Total Customers</span>
                        <h4 class="fw-bold mb-0 mt-1 text-dark">{{ number_format($metrics['totalCustomers']) }}</h4>
                    </div>
                    <span class="kpi-icon bg-success-subtle text-success">
                        <i class="bi bi-people"></i>
                    </span>
                </div>
                <div class="mt-3 small text-muted">
                    Registered shoppers
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-4 col-xxl-2">
            <div class="card card-clean kpi-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Pending Orders</span>
                        <h4 class="fw-bold mb-0 mt-1 text-warning-emphasis">{{ number_format($metrics['pendingOrders']) }}</h4>
                    </div>
                    <span class="kpi-icon bg-warning-subtle text-warning-emphasis">
                        <i class="bi bi-hourglass-split"></i>
                    </span>
                </div>
                <div class="mt-3 small text-warning-emphasis">
                    Awaiting confirmation
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-4 col-xxl-2">
            <div class="card card-clean kpi-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-muted small fw-semibold d-block">Low Stock Products</span>
                        <h4 class="fw-bold mb-0 mt-1 text-danger">{{ number_format($metrics['lowStockProducts']) }}</h4>
                    </div>
                    <span class="kpi-icon bg-danger-subtle text-danger">
                        <i class="bi bi-exclamation-triangle"></i>
                    </span>
                </div>
                <div class="mt-3 small text-danger">
                    Needs restocking soon
                </div>
            </div>
        </div>
    </div>

    <!-- 4 Analytics Charts -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-7">
            <div class="card card-clean p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0">Monthly Revenue</h6>
                        <small class="text-muted">Last 12 months revenue trend ({{ $currencySymbol }})</small>
                    </div>
                    <span class="badge bg-success-subtle text-success">12 Months</span>
                </div>
                <div class="chart-container">
                    <canvas id="monthlyRevenueChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card card-clean p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0">Daily Orders</h6>
                        <small class="text-muted">Order volume over the last 14 days</small>
                    </div>
                    <span class="badge bg-light text-dark border">14 Days</span>
                </div>
                <div class="chart-container">
                    <canvas id="dailyOrdersChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="card card-clean p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0">Best-Selling Products</h6>
                        <small class="text-muted">Top products ranked by units sold</small>
                    </div>
                    <span class="badge bg-success-subtle text-success">Top 6</span>
                </div>
                <div class="chart-container">
                    <canvas id="bestSellingProductsChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card card-clean p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0">Category-Wise Sales</h6>
                        <small class="text-muted">Revenue share across grocery categories</small>
                    </div>
                    <span class="badge bg-light text-dark border">Revenue Split</span>
                </div>
                <div class="chart-container">
                    <canvas id="categorySalesChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders & Low Stock Alert -->
    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <div class="card card-clean overflow-hidden h-100">
                <div class="p-3 p-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="fw-bold mb-0">Recent Orders</h6>
                        <small class="text-muted">Latest customer transactions requiring attention</small>
                    </div>
                    <div class="input-group input-group-sm" style="max-width: 240px;">
                        <span class="input-group-text bg-light border-end-0">
                            <i class="bi bi-search text-muted"></i>
                        </span>
                        <input
                            type="search"
                            id="dashboardOrderSearch"
                            class="form-control border-start-0"
                            placeholder="Filter order or customer..."
                        >
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="recentOrdersTable" class="table table-hover table-clean mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Order ID</th>
                                <th>Customer Name</th>
                                <th>Order Date</th>
                                <th>Total Amount</th>
                                <th>Payment Method</th>
                                <th>Order Status</th>
                                <th class="text-end pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentOrders as $order)
                                @php
                                    $itemsSummary = $order->items
                                        ->map(fn ($item) => $item->product_name.' × '.$item->quantity)
                                        ->implode(', ');
                                @endphp
                                <tr data-search="{{ $order->order_number }} {{ $order->user?->name }} {{ $order->order_status }} {{ $order->payment_method }}">
                                    <td class="ps-4 fw-semibold text-success">
                                        #{{ $order->order_number }}
                                    </td>
                                    <td>
                                        <div class="fw-medium">{{ $order->user?->name ?? 'Guest Customer' }}</div>
                                        <small class="text-muted">{{ $order->user?->email }}</small>
                                    </td>
                                    <td class="text-muted">
                                        {{ optional($order->ordered_at)->format('d M Y, h:i A') }}
                                    </td>
                                    <td class="fw-semibold">
                                        {{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border text-uppercase">
                                            {{ $order->payment_method }}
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
                                                data-bs-target="#orderQuickViewModal"
                                                data-order-number="#{{ $order->order_number }}"
                                                data-customer-name="{{ $order->user?->name ?? 'Guest Customer' }}"
                                                data-customer-email="{{ $order->user?->email ?? 'N/A' }}"
                                                data-order-date="{{ optional($order->ordered_at)->format('d M Y, h:i A') }}"
                                                data-payment-method="{{ strtoupper((string) $order->payment_method) }} ({{ ucfirst((string) $order->payment_status) }})"
                                                data-order-status="{{ $order->status_label }}"
                                                data-total-amount="{{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}"
                                                data-items-summary="{{ $itemsSummary ?: 'No line items recorded' }}"
                                            >
                                                <i class="bi bi-eye me-1"></i>View Details
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                        No orders placed yet. Recent orders will appear here once customers check out.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card card-clean h-100">
                <div class="p-3 p-md-4 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0">Low Stock Watchlist</h6>
                        <small class="text-muted">Items at or below stock threshold</small>
                    </div>
                    <span class="badge bg-danger-subtle text-danger">{{ $metrics['lowStockProducts'] }}</span>
                </div>

                <div class="list-group list-group-flush">
                    @forelse ($lowStockItems as $product)
                        <div class="list-group-item px-4 py-3 d-flex justify-content-between align-items-center">
                            <div class="min-w-0 pe-2">
                                <div class="fw-semibold text-truncate">{{ $product->name }}</div>
                                <small class="text-muted">
                                    {{ $product->category?->name ?? 'Uncategorized' }} &middot; SKU: {{ $product->sku }}
                                </small>
                            </div>
                            <span class="badge {{ $product->stock_quantity === 0 ? 'bg-danger' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}">
                                {{ $product->stock_quantity }} {{ $product->unit }}
                            </span>
                        </div>
                    @empty
                        <div class="p-4 text-center text-muted small">
                            <i class="bi bi-check2-circle text-success fs-3 d-block mb-2"></i>
                            All products have healthy inventory levels.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Order Quick-View Modal -->
    <div class="modal fade" id="orderQuickViewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-success-subtle border-bottom-0">
                    <h5 class="modal-title fw-bold text-success">
                        <i class="bi bi-receipt me-2"></i>Order <span id="qvOrderNumber"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <dl class="row mb-0 small">
                        <dt class="col-5 text-muted">Customer</dt>
                        <dd class="col-7 fw-semibold" id="qvCustomerName"></dd>

                        <dt class="col-5 text-muted">Email</dt>
                        <dd class="col-7" id="qvCustomerEmail"></dd>

                        <dt class="col-5 text-muted">Order Date</dt>
                        <dd class="col-7" id="qvOrderDate"></dd>

                        <dt class="col-5 text-muted">Payment</dt>
                        <dd class="col-7" id="qvPaymentMethod"></dd>

                        <dt class="col-5 text-muted">Status</dt>
                        <dd class="col-7 fw-semibold text-success" id="qvOrderStatus"></dd>

                        <dt class="col-5 text-muted">Total Amount</dt>
                        <dd class="col-7 fw-bold" id="qvTotalAmount"></dd>

                        <dt class="col-5 text-muted">Items</dt>
                        <dd class="col-7" id="qvItemsSummary"></dd>
                    </dl>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-emerald btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const chartData = @json($charts);
    const currencySymbol = @json($currencySymbol);

    const emerald = '#15803d';
    const emeraldLight = 'rgba(34, 197, 94, 0.18)';
    const palette = ['#15803d', '#22c55e', '#10b981', '#0d9488', '#84cc16', '#f59e0b'];

    // 1. Monthly Revenue Line Chart
    const monthlyCtx = document.getElementById('monthlyRevenueChart');
    if (monthlyCtx) {
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: chartData.monthlyRevenue.labels,
                datasets: [{
                    label: 'Revenue (' + currencySymbol + ')',
                    data: chartData.monthlyRevenue.data,
                    borderColor: emerald,
                    backgroundColor: emeraldLight,
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                    pointBackgroundColor: emerald
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // 2. Daily Orders Bar Chart
    const dailyCtx = document.getElementById('dailyOrdersChart');
    if (dailyCtx) {
        new Chart(dailyCtx, {
            type: 'bar',
            data: {
                labels: chartData.dailyOrders.labels,
                datasets: [{
                    label: 'Orders',
                    data: chartData.dailyOrders.data,
                    backgroundColor: '#22c55e',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // 3. Best-Selling Products Horizontal Bar Chart
    const bestCtx = document.getElementById('bestSellingProductsChart');
    if (bestCtx) {
        const hasProducts = chartData.bestSellingProducts.labels.length > 0;
        new Chart(bestCtx, {
            type: 'bar',
            data: {
                labels: hasProducts ? chartData.bestSellingProducts.labels : ['No sales data yet'],
                datasets: [{
                    label: 'Units Sold',
                    data: hasProducts ? chartData.bestSellingProducts.data : [0],
                    backgroundColor: emerald,
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                    y: { grid: { display: false } }
                }
            }
        });
    }

    // 4. Category-Wise Sales Doughnut Chart
    const catCtx = document.getElementById('categorySalesChart');
    if (catCtx) {
        const hasCategories = chartData.categorySales.labels.length > 0;
        new Chart(catCtx, {
            type: 'doughnut',
            data: {
                labels: hasCategories ? chartData.categorySales.labels : ['No category sales yet'],
                datasets: [{
                    data: hasCategories ? chartData.categorySales.data : [1],
                    backgroundColor: hasCategories ? palette : ['#e2e8f0'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, padding: 14 } }
                }
            }
        });
    }
});
</script>
@endpush
