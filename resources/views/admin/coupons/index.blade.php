@extends('admin.layouts.app')

@section('title', 'Coupon Management')
@section('page_title', 'Coupon Management')
@section('page_subtitle', 'Create promotional discount codes, usage limits, and validity schedules')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Promotional Coupons</h4>
            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                <span>Total: <strong class="text-dark">{{ $stats['total'] }}</strong></span>
                <span>&middot;</span>
                <span class="text-success">Active: <strong>{{ $stats['active'] }}</strong></span>
                <span>&middot;</span>
                <span class="text-danger">Expired: <strong>{{ $stats['expired'] }}</strong></span>
                <span>&middot;</span>
                <span>Total Redemptions: <strong class="text-dark">{{ $stats['redemptions'] }}</strong></span>
            </div>
        </div>

        <a href="{{ route('admin.coupons.create') }}" class="btn btn-emerald fw-semibold">
            <i class="bi bi-plus-lg me-1"></i> Create Coupon
        </a>
    </div>

    <!-- Search & Filter Bar -->
    <div class="card card-clean p-3 mb-4">
        <form method="GET" action="{{ route('admin.coupons.index') }}" class="row g-2 align-items-center">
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
                        placeholder="Search by coupon code or description..."
                    >
                </div>
            </div>

            <div class="col-6 col-md-2">
                <select name="status" class="form-select" aria-label="Filter by coupon status">
                    <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>All Statuses</option>
                    <option value="active" {{ $filters['status'] === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="scheduled" {{ $filters['status'] === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                    <option value="expired" {{ $filters['status'] === 'expired' ? 'selected' : '' }}>Expired</option>
                    <option value="inactive" {{ $filters['status'] === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div class="col-6 col-md-2">
                <select name="type" class="form-select" aria-label="Filter by discount type">
                    <option value="all" {{ $filters['type'] === 'all' ? 'selected' : '' }}>All Types</option>
                    <option value="percentage" {{ $filters['type'] === 'percentage' ? 'selected' : '' }}>Percentage</option>
                    <option value="fixed" {{ $filters['type'] === 'fixed' ? 'selected' : '' }}>Fixed Amount</option>
                </select>
            </div>

            <div class="col-12 col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-emerald px-3">Filter</button>
                @if ($filters['search'] !== '' || $filters['status'] !== 'all' || $filters['type'] !== 'all')
                    <a href="{{ route('admin.coupons.index') }}" class="btn btn-light border">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Coupons Table -->
    <div class="card card-clean overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover table-clean mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Coupon Code</th>
                        <th>Discount</th>
                        <th>Min. Order</th>
                        <th>Usage</th>
                        <th>Validity Window</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($coupons as $coupon)
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-2">
                                    <code class="bg-success-subtle text-success fw-bold px-2 py-1 rounded border border-success-subtle">
                                        {{ $coupon->code }}
                                    </code>
                                </div>
                                @if ($coupon->description)
                                    <div class="text-muted small mt-1 text-truncate" style="max-width: 240px;">
                                        {{ $coupon->description }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if ($coupon->type === \App\Models\Coupon::TYPE_PERCENTAGE)
                                    <div class="fw-semibold text-dark">{{ rtrim(rtrim(number_format((float) $coupon->value, 2), '0'), '.') }}% OFF</div>
                                    @if ($coupon->max_discount_amount !== null)
                                        <div class="small text-muted">
                                            Up to {{ $currencySymbol }}{{ number_format((float) $coupon->max_discount_amount, 2) }}
                                        </div>
                                    @else
                                        <div class="small text-muted">No max cap</div>
                                    @endif
                                @else
                                    <div class="fw-semibold text-dark">{{ $currencySymbol }}{{ number_format((float) $coupon->value, 2) }} OFF</div>
                                    <div class="small text-muted">Fixed discount</div>
                                @endif
                            </td>
                            <td>
                                <span class="fw-medium">{{ $currencySymbol }}{{ number_format((float) $coupon->min_order_amount, 2) }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">
                                    {{ $coupon->used_count }} / {{ $coupon->usage_limit ?? '∞' }}
                                </div>
                                <div class="small text-muted">
                                    Per customer: {{ $coupon->per_customer_limit ?? 'Unlimited' }}
                                </div>
                            </td>
                            <td class="small">
                                @if ($coupon->starts_at || $coupon->expires_at)
                                    @if ($coupon->starts_at)
                                        <div class="text-muted">From: <span class="text-dark">{{ $coupon->starts_at->format('d M Y H:i') }}</span></div>
                                    @endif
                                    @if ($coupon->expires_at)
                                        <div class="text-muted">Ends: <span class="{{ $coupon->isExpired() ? 'text-danger fw-semibold' : 'text-dark' }}">{{ $coupon->expires_at->format('d M Y H:i') }}</span></div>
                                    @endif
                                @else
                                    <span class="text-muted">Always valid</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $coupon->status_badge_class }}">
                                    {{ $coupon->status_label }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                    <a href="{{ route('admin.coupons.show', $coupon) }}"
                                       class="btn btn-sm btn-light border"
                                       title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    <a href="{{ route('admin.coupons.edit', $coupon) }}"
                                       class="btn btn-sm btn-outline-success"
                                       title="Edit Coupon">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    <button type="button"
                                            class="btn btn-sm {{ $coupon->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}"
                                            title="{{ $coupon->is_active ? 'Deactivate Coupon' : 'Activate Coupon' }}"
                                            data-confirm-form="#toggle-coupon-{{ $coupon->id }}"
                                            data-confirm-message="{{ $coupon->is_active ? 'Deactivate coupon &quot;' . $coupon->code . '&quot;? Customers will no longer be able to apply it.' : 'Activate coupon &quot;' . $coupon->code . '&quot; for customer checkout?' }}"
                                            data-confirm-btn-class="btn {{ $coupon->is_active ? 'btn-warning' : 'btn-emerald' }}"
                                            data-confirm-btn-text="{{ $coupon->is_active ? 'Deactivate' : 'Activate' }}">
                                        <i class="bi {{ $coupon->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                    </button>

                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            title="Delete Coupon"
                                            data-confirm-form="#delete-coupon-{{ $coupon->id }}"
                                            data-confirm-message="Are you sure you want to delete coupon &quot;{{ $coupon->code }}&quot;? This action cannot be undone."
                                            data-confirm-btn-class="btn btn-danger"
                                            data-confirm-btn-text="Delete Coupon">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>

                                <form id="toggle-coupon-{{ $coupon->id }}"
                                      method="POST"
                                      action="{{ route('admin.coupons.toggle-status', $coupon) }}"
                                      class="d-none">
                                    @csrf
                                    @method('PATCH')
                                </form>

                                <form id="delete-coupon-{{ $coupon->id }}"
                                      method="POST"
                                      action="{{ route('admin.coupons.destroy', $coupon) }}"
                                      class="d-none">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-ticket-perforated fs-2 d-block mb-2 text-success opacity-50"></i>
                                <div class="fw-semibold text-dark mb-1">No coupons found</div>
                                <p class="small mb-3">
                                    @if ($filters['search'] !== '' || $filters['status'] !== 'all' || $filters['type'] !== 'all')
                                        Try clearing your search or filter selections.
                                    @else
                                        Create your first discount coupon to run grocery promotions.
                                    @endif
                                </p>
                                <a href="{{ route('admin.coupons.create') }}" class="btn btn-emerald btn-sm">
                                    <i class="bi bi-plus-lg me-1"></i> Create Coupon
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($coupons->hasPages())
            <div class="px-4 py-3 border-top bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Showing {{ $coupons->firstItem() }} to {{ $coupons->lastItem() }} of {{ $coupons->total() }} coupons
                </div>
                <div>
                    {{ $coupons->links() }}
                </div>
            </div>
        @endif
    </div>
@endsection
