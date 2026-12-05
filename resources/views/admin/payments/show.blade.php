@extends('admin.layouts.app')

@section('title', 'Payment #'.$payment->id)
@section('page_title', 'Payment Details')
@section('page_subtitle', 'Transaction #'.$payment->id.' for Order #'.($payment->order?->order_number ?? $payment->order_id))

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-bold mb-0">Payment #{{ $payment->id }}</h4>
                <span class="badge {{ $payment->status_badge_class }}">{{ ucfirst((string) $payment->status) }}</span>
            </div>
            <div class="small text-muted">
                Order:
                @if ($payment->order)
                    <a href="{{ route('admin.orders.show', $payment->order) }}" class="text-success fw-semibold text-decoration-none">
                        #{{ $payment->order->order_number }}
                    </a>
                    (Order ID: #{{ $payment->order->id }})
                @else
                    #{{ $payment->order_id }}
                @endif
            </div>
        </div>

        <a href="{{ route('admin.payments.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Payments
        </a>
    </div>

    <div class="row g-4">
        <!-- Left Column: Transaction & Gateway Details -->
        <div class="col-12 col-lg-7">
            <div class="card card-clean p-4 mb-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Transaction Summary</h6>

                <dl class="row small mb-0">
                    <dt class="col-sm-4 text-muted mb-2">Payment ID</dt>
                    <dd class="col-sm-8 fw-semibold mb-2">#{{ $payment->id }}</dd>

                    <dt class="col-sm-4 text-muted mb-2">Order ID / Number</dt>
                    <dd class="col-sm-8 mb-2">
                        @if ($payment->order)
                            <a href="{{ route('admin.orders.show', $payment->order) }}" class="fw-semibold text-success text-decoration-none">
                                #{{ $payment->order->order_number }}
                            </a>
                            <span class="text-muted">(ID: {{ $payment->order->id }})</span>
                        @else
                            #{{ $payment->order_id }}
                        @endif
                    </dd>

                    <dt class="col-sm-4 text-muted mb-2">Customer Name</dt>
                    <dd class="col-sm-8 fw-semibold mb-2">{{ $payment->user?->name ?? 'Guest Customer' }}</dd>

                    <dt class="col-sm-4 text-muted mb-2">Customer Email</dt>
                    <dd class="col-sm-8 mb-2">{{ $payment->user?->email ?? 'N/A' }}</dd>

                    <dt class="col-sm-4 text-muted mb-2">Payment Method</dt>
                    <dd class="col-sm-8 mb-2">
                        <span class="badge bg-light text-dark border text-uppercase">{{ $payment->payment_method }}</span>
                    </dd>

                    <dt class="col-sm-4 text-muted mb-2">Transaction ID</dt>
                    <dd class="col-sm-8 mb-2">
                        @if ($payment->transaction_id)
                            <code>{{ $payment->transaction_id }}</code>
                        @else
                            <span class="text-muted">Pending confirmation</span>
                        @endif
                    </dd>

                    <dt class="col-sm-4 text-muted mb-2">Payment Amount</dt>
                    <dd class="col-sm-8 fw-bold text-success fs-6 mb-2">
                        {{ $currencySymbol }}{{ number_format((float) $payment->amount, 2) }}
                    </dd>

                    <dt class="col-sm-4 text-muted mb-2">Payment Status</dt>
                    <dd class="col-sm-8 mb-2">
                        <span class="badge {{ $payment->status_badge_class }}">{{ ucfirst((string) $payment->status) }}</span>
                    </dd>

                    <dt class="col-sm-4 text-muted mb-0">Payment Date</dt>
                    <dd class="col-sm-8 mb-0">
                        {{ $payment->paid_at ? $payment->paid_at->format('d M Y, h:i A') : 'Not yet paid' }}
                    </dd>
                </dl>
            </div>

            <!-- Gateway / COD / Refund Audit References -->
            <div class="card card-clean p-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Gateway &amp; Audit Reference</h6>

                @if ($payment->payment_method === 'razorpay')
                    <dl class="row small mb-3">
                        <dt class="col-sm-4 text-muted mb-2">Razorpay Order ID</dt>
                        <dd class="col-sm-8 mb-2"><code>{{ $payment->razorpay_order_id ?: '—' }}</code></dd>

                        <dt class="col-sm-4 text-muted mb-2">Razorpay Payment ID</dt>
                        <dd class="col-sm-8 mb-2"><code>{{ $payment->razorpay_payment_id ?: '—' }}</code></dd>

                        <dt class="col-sm-4 text-muted mb-0">Signature Verification</dt>
                        <dd class="col-sm-8 mb-0">
                            @if ($payment->razorpay_signature)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <i class="bi bi-shield-check me-1"></i>HMAC-SHA256 Verified
                                </span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                    Not Verified Yet
                                </span>
                            @endif
                        </dd>
                    </dl>
                @endif

                @if ($payment->collected_at)
                    <div class="alert alert-success-subtle border border-success-subtle small mb-3">
                        <div class="fw-bold text-success mb-1"><i class="bi bi-cash-coin me-1"></i>COD Collection Recorded</div>
                        <div>Collected by: <strong>{{ $payment->collectedByAdmin?->name ?? 'Admin #'.$payment->collected_by_admin_id }}</strong></div>
                        <div>Collected at: {{ $payment->collected_at->format('d M Y, h:i A') }}</div>
                    </div>
                @endif

                @if ($payment->status === \App\Models\Payment::STATUS_REFUNDED)
                    <div class="alert alert-info-subtle border border-info-subtle small mb-3">
                        <div class="fw-bold text-info-emphasis mb-1"><i class="bi bi-arrow-counterclockwise me-1"></i>Refund Processed</div>
                        <div>Refund Ref: <code>{{ $payment->refund_transaction_id }}</code></div>
                        <div>Amount: <strong>{{ $currencySymbol }}{{ number_format((float) $payment->refund_amount, 2) }}</strong></div>
                        <div>Reason: {{ $payment->refund_reason }}</div>
                        <div>Processed by: {{ $payment->refundedByAdmin?->name ?? 'Admin #'.$payment->refunded_by_admin_id }} on {{ optional($payment->refunded_at)->format('d M Y, h:i A') }}</div>
                    </div>
                @endif

                @if (! empty($payment->gateway_response))
                    <div class="small fw-semibold text-muted mb-1">Gateway Response Log</div>
                    <pre class="bg-light border rounded p-3 small mb-0">{{ json_encode($payment->gateway_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                @elseif (! $payment->collected_at && $payment->status !== \App\Models\Payment::STATUS_REFUNDED)
                    <p class="text-muted small mb-0">No gateway response payload recorded yet.</p>
                @endif
            </div>
        </div>

        <!-- Right Column: Payment Actions (COD Collection, Razorpay Verification, Refund Review) -->
        <div class="col-12 col-lg-5">
            @if ($payment->canCollectCod())
                <div class="card card-clean p-4 mb-4">
                    <h6 class="fw-bold mb-2 pb-2 border-bottom">Cash on Delivery Collection</h6>
                    <p class="small text-muted mb-3">
                        Mark this COD payment as collected once cash or doorstep payment has been received from the customer.
                    </p>
                    <button type="button"
                            class="btn btn-emerald w-100 fw-semibold"
                            data-confirm-form="#collect-cod-detail-form"
                            data-confirm-message="Confirm COD collection of {{ $currencySymbol }}{{ number_format((float) $payment->amount, 2) }}?"
                            data-confirm-btn-class="btn btn-emerald"
                            data-confirm-btn-text="Mark as Collected">
                        <i class="bi bi-cash-coin me-1"></i> Mark COD Payment Collected
                    </button>

                    <form id="collect-cod-detail-form"
                          method="POST"
                          action="{{ route('admin.payments.collect-cod', $payment) }}"
                          class="d-none">
                        @csrf
                        @method('PATCH')
                    </form>
                </div>
            @endif

            @if ($payment->payment_method === 'razorpay' && in_array($payment->status, [\App\Models\Payment::STATUS_PENDING, \App\Models\Payment::STATUS_PROCESSING, \App\Models\Payment::STATUS_FAILED], true))
                <div class="card card-clean p-4 mb-4">
                    <h6 class="fw-bold mb-2 pb-2 border-bottom">Razorpay Gateway Verification</h6>
                    <div class="alert alert-light border small mb-3">
                        <i class="bi bi-shield-lock text-success me-1"></i>
                        Razorpay payments cannot be marked successful manually. Provide the gateway parameters to verify the HMAC-SHA256 signature on the server.
                    </div>

                    <form method="POST" action="{{ route('admin.payments.verify-razorpay', $payment) }}" novalidate>
                        @csrf

                        <div class="mb-2">
                            <label for="razorpay_order_id" class="form-label small fw-semibold">Razorpay Order ID</label>
                            <input
                                type="text"
                                id="razorpay_order_id"
                                name="razorpay_order_id"
                                value="{{ old('razorpay_order_id', $payment->razorpay_order_id) }}"
                                class="form-control form-control-sm @error('razorpay_order_id') is-invalid @enderror"
                                required
                            >
                            @error('razorpay_order_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-2">
                            <label for="razorpay_payment_id" class="form-label small fw-semibold">Razorpay Payment ID</label>
                            <input
                                type="text"
                                id="razorpay_payment_id"
                                name="razorpay_payment_id"
                                value="{{ old('razorpay_payment_id', $payment->razorpay_payment_id) }}"
                                class="form-control form-control-sm @error('razorpay_payment_id') is-invalid @enderror"
                                required
                            >
                            @error('razorpay_payment_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="razorpay_signature" class="form-label small fw-semibold">Gateway Signature</label>
                            <input
                                type="text"
                                id="razorpay_signature"
                                name="razorpay_signature"
                                class="form-control form-control-sm @error('razorpay_signature') is-invalid @enderror"
                                required
                            >
                            @error('razorpay_signature')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-emerald btn-sm w-100 fw-semibold">
                            <i class="bi bi-shield-check me-1"></i> Verify Signature &amp; Mark Paid
                        </button>
                    </form>
                </div>
            @endif

            @if ($payment->canBeRefunded())
                <div class="card card-clean p-4">
                    <h6 class="fw-bold mb-2 pb-2 border-bottom">Refund Management</h6>
                    <p class="small text-muted mb-3">
                        @if ($payment->payment_method === 'razorpay')
                            Submits a refund request to Razorpay and updates status only after gateway confirmation.
                        @else
                            Records a Cash on Delivery refund transaction reference and updates payment status.
                        @endif
                    </p>

                    <form id="processRefundForm" method="POST" action="{{ route('admin.payments.refund', $payment) }}" novalidate>
                        @csrf

                        <div class="mb-3">
                            <label for="refund_amount" class="form-label small fw-semibold">
                                Refund Amount ({{ $currencySymbol }}) <span class="text-danger">*</span>
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="0.01"
                                max="{{ $payment->amount }}"
                                id="refund_amount"
                                name="refund_amount"
                                value="{{ old('refund_amount', $payment->amount) }}"
                                class="form-control @error('refund_amount') is-invalid @enderror"
                                required
                            >
                            @error('refund_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="refund_reason" class="form-label small fw-semibold">
                                Refund Reason <span class="text-danger">*</span>
                            </label>
                            <textarea
                                id="refund_reason"
                                name="refund_reason"
                                rows="3"
                                class="form-control @error('refund_reason') is-invalid @enderror"
                                placeholder="Reason for refunding this transaction..."
                                required
                            >{{ old('refund_reason') }}</textarea>
                            @error('refund_reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="button"
                                class="btn btn-outline-danger w-100 fw-semibold"
                                data-confirm-form="#processRefundForm"
                                data-confirm-message="Process refund for Payment #{{ $payment->id }} ({{ $currencySymbol }}{{ number_format((float) $payment->amount, 2) }})? This cannot be undone."
                                data-confirm-btn-class="btn btn-danger"
                                data-confirm-btn-text="Confirm Refund">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Issue Refund
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection
