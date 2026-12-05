@extends('admin.layouts.app')

@section('title', 'Coupon Details - ' . $coupon->code)
@section('page_title', 'Coupon Details')
@section('page_subtitle', 'Inspect coupon configuration and customer redemption history')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <code class="bg-success-subtle text-success fw-bold fs-4 px-3 py-2 rounded border border-success-subtle">
                {{ $coupon->code }}
            </code>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h4 class="fw-bold mb-0">{{ $coupon->code }}</h4>
                    <span class="badge {{ $coupon->status_badge_class }}">{{ $coupon->status_label }}</span>
                </div>
                <p class="text-muted small mb-0">{{ $coupon->description ?: 'No description provided.' }}</p>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn btn-emerald btn-sm">
                <i class="bi bi-pencil-square me-1"></i> Edit Coupon
            </a>

            <button type="button"
                    class="btn btn-sm {{ $coupon->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}"
                    data-confirm-form="#toggle-show-coupon"
                    data-confirm-message="{{ $coupon->is_active ? 'Deactivate coupon &quot;' . $coupon->code . '&quot;?' : 'Activate coupon &quot;' . $coupon->code . '&quot;?' }}"
                    data-confirm-btn-class="btn {{ $coupon->is_active ? 'btn-warning' : 'btn-emerald' }}"
                    data-confirm-btn-text="{{ $coupon->is_active ? 'Deactivate' : 'Activate' }}">
                <i class="bi {{ $coupon->is_active ? 'bi-pause-circle' : 'bi-play-circle' }} me-1"></i>
                {{ $coupon->is_active ? 'Deactivate' : 'Activate' }}
            </button>

            <a href="{{ route('admin.coupons.index') }}" class="btn btn-light border btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Coupons
            </a>
        </div>
    </div>

    <form id="toggle-show-coupon" method="POST" action="{{ route('admin.coupons.toggle-status', $coupon) }}" class="d-none">
        @csrf
        @method('PATCH')
    </form>

    <div class="row g-4 mb-4">
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card card-clean p-3 h-100">
                <div class="small text-muted mb-1">Discount Offer</div>
                <div class="fs-4 fw-bold text-success">
                    @if ($coupon->type === \App\Models\Coupon::TYPE_PERCENTAGE)
                        {{ rtrim(rtrim(number_format((float) $coupon->value, 2), '0'), '.') }}% OFF
                    @else
                        {{ $currencySymbol }}{{ number_format((float) $coupon->value, 2) }} OFF
                    @endif
                </div>
                <div class="small text-muted mt-1">
                    @if ($coupon->type === \App\Models\Coupon::TYPE_PERCENTAGE && $coupon->max_discount_amount !== null)
                        Max cap: {{ $currencySymbol }}{{ number_format((float) $coupon->max_discount_amount, 2) }}
                    @elseif ($coupon->type === \App\Models\Coupon::TYPE_PERCENTAGE)
                        No maximum cap
                    @else
                        Fixed deduction
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card card-clean p-3 h-100">
                <div class="small text-muted mb-1">Minimum Order Amount</div>
                <div class="fs-4 fw-bold text-dark">
                    {{ $currencySymbol }}{{ number_format((float) $coupon->min_order_amount, 2) }}
                </div>
                <div class="small text-muted mt-1">Required subtotal before discount</div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card card-clean p-3 h-100">
                <div class="small text-muted mb-1">Total Redemptions</div>
                <div class="fs-4 fw-bold text-dark">
                    {{ $coupon->used_count }} <span class="fs-6 fw-normal text-muted">/ {{ $coupon->usage_limit ?? '∞' }}</span>
                </div>
                <div class="small text-muted mt-1">
                    Per customer limit: {{ $coupon->per_customer_limit ?? 'Unlimited' }}
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card card-clean p-3 h-100">
                <div class="small text-muted mb-1">Total Discount Granted</div>
                <div class="fs-4 fw-bold text-dark">
                    {{ $currencySymbol }}{{ number_format((float) ($coupon->total_discount_given ?? 0), 2) }}
                </div>
                <div class="small text-muted mt-1">
                    @if ($coupon->expires_at)
                        Expires {{ $coupon->expires_at->format('d M Y, h:i A') }}
                    @else
                        No expiry date
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-4">
            <div class="card card-clean p-4 h-100">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Coupon Configuration</h6>
                <dl class="row mb-0 small g-2">
                    <dt class="col-5 text-muted">Discount Type</dt>
                    <dd class="col-7 fw-medium text-capitalize">{{ $coupon->type }}</dd>

                    <dt class="col-5 text-muted">Start Date</dt>
                    <dd class="col-7">{{ $coupon->starts_at ? $coupon->starts_at->format('d M Y, h:i A') : 'Immediate' }}</dd>

                    <dt class="col-5 text-muted">Expiry Date</dt>
                    <dd class="col-7">{{ $coupon->expires_at ? $coupon->expires_at->format('d M Y, h:i A') : 'Never' }}</dd>

                    <dt class="col-5 text-muted">Created At</dt>
                    <dd class="col-7">{{ optional($coupon->created_at)->format('d M Y, h:i A') }}</dd>

                    <dt class="col-5 text-muted">Last Updated</dt>
                    <dd class="col-7">{{ optional($coupon->updated_at)->format('d M Y, h:i A') }}</dd>
                </dl>
            </div>
        </div>

        <div class="col-12 col-lg-8">
            <div class="card card-clean overflow-hidden">
                <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Redemption History</h6>
                    <span class="badge bg-light text-dark border">{{ $coupon->usages_count }} {{ Str::plural('usage', $coupon->usages_count) }}</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-clean mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Order #</th>
                                <th>Customer</th>
                                <th>Discount Saved</th>
                                <th>Order Total</th>
                                <th class="pe-4">Redeemed At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($usages as $usage)
                                <tr>
                                    <td class="ps-4">
                                        @if ($usage->order)
                                            <a href="{{ route('admin.orders.show', $usage->order) }}" class="fw-semibold text-success text-decoration-none">
                                                #{{ $usage->order->order_number }}
                                            </a>
                                        @else
                                            <span class="text-muted">Order #{{ $usage->order_id }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-medium">{{ $usage->user?->name ?? 'Deleted Customer' }}</div>
                                        <div class="small text-muted">{{ $usage->user?->email }}</div>
                                    </td>
                                    <td class="fw-semibold text-success">
                                        -{{ $currencySymbol }}{{ number_format((float) $usage->discount_amount, 2) }}
                                    </td>
                                    <td>
                                        {{ $currencySymbol }}{{ number_format((float) ($usage->order?->total_amount ?? 0), 2) }}
                                    </td>
                                    <td class="small text-muted pe-4">
                                        {{ optional($usage->used_at)->format('d M Y, h:i A') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        No customers have redeemed this coupon yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($usages->hasPages())
                    <div class="px-4 py-3 border-top bg-white">
                        {{ $usages->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
