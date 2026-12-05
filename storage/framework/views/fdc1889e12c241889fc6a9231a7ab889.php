<?php $__env->startSection('title', 'Payment #'.$payment->id); ?>
<?php $__env->startSection('page_title', 'Payment Details'); ?>
<?php $__env->startSection('page_subtitle', 'Transaction #'.$payment->id.' for Order #'.($payment->order?->order_number ?? $payment->order_id)); ?>

<?php $__env->startSection('content'); ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-bold mb-0">Payment #<?php echo e($payment->id); ?></h4>
                <span class="badge <?php echo e($payment->status_badge_class); ?>"><?php echo e(ucfirst((string) $payment->status)); ?></span>
            </div>
            <div class="small text-muted">
                Order:
                <?php if($payment->order): ?>
                    <a href="<?php echo e(route('admin.orders.show', $payment->order)); ?>" class="text-success fw-semibold text-decoration-none">
                        #<?php echo e($payment->order->order_number); ?>

                    </a>
                    (Order ID: #<?php echo e($payment->order->id); ?>)
                <?php else: ?>
                    #<?php echo e($payment->order_id); ?>

                <?php endif; ?>
            </div>
        </div>

        <a href="<?php echo e(route('admin.payments.index')); ?>" class="btn btn-light border btn-sm">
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
                    <dd class="col-sm-8 fw-semibold mb-2">#<?php echo e($payment->id); ?></dd>

                    <dt class="col-sm-4 text-muted mb-2">Order ID / Number</dt>
                    <dd class="col-sm-8 mb-2">
                        <?php if($payment->order): ?>
                            <a href="<?php echo e(route('admin.orders.show', $payment->order)); ?>" class="fw-semibold text-success text-decoration-none">
                                #<?php echo e($payment->order->order_number); ?>

                            </a>
                            <span class="text-muted">(ID: <?php echo e($payment->order->id); ?>)</span>
                        <?php else: ?>
                            #<?php echo e($payment->order_id); ?>

                        <?php endif; ?>
                    </dd>

                    <dt class="col-sm-4 text-muted mb-2">Customer Name</dt>
                    <dd class="col-sm-8 fw-semibold mb-2"><?php echo e($payment->user?->name ?? 'Guest Customer'); ?></dd>

                    <dt class="col-sm-4 text-muted mb-2">Customer Email</dt>
                    <dd class="col-sm-8 mb-2"><?php echo e($payment->user?->email ?? 'N/A'); ?></dd>

                    <dt class="col-sm-4 text-muted mb-2">Payment Method</dt>
                    <dd class="col-sm-8 mb-2">
                        <span class="badge bg-light text-dark border text-uppercase"><?php echo e($payment->payment_method); ?></span>
                    </dd>

                    <dt class="col-sm-4 text-muted mb-2">Transaction ID</dt>
                    <dd class="col-sm-8 mb-2">
                        <?php if($payment->transaction_id): ?>
                            <code><?php echo e($payment->transaction_id); ?></code>
                        <?php else: ?>
                            <span class="text-muted">Pending confirmation</span>
                        <?php endif; ?>
                    </dd>

                    <dt class="col-sm-4 text-muted mb-2">Payment Amount</dt>
                    <dd class="col-sm-8 fw-bold text-success fs-6 mb-2">
                        <?php echo e($currencySymbol); ?><?php echo e(number_format((float) $payment->amount, 2)); ?>

                    </dd>

                    <dt class="col-sm-4 text-muted mb-2">Payment Status</dt>
                    <dd class="col-sm-8 mb-2">
                        <span class="badge <?php echo e($payment->status_badge_class); ?>"><?php echo e(ucfirst((string) $payment->status)); ?></span>
                    </dd>

                    <dt class="col-sm-4 text-muted mb-0">Payment Date</dt>
                    <dd class="col-sm-8 mb-0">
                        <?php echo e($payment->paid_at ? $payment->paid_at->format('d M Y, h:i A') : 'Not yet paid'); ?>

                    </dd>
                </dl>
            </div>

            <!-- Gateway / COD / Refund Audit References -->
            <div class="card card-clean p-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Gateway &amp; Audit Reference</h6>

                <?php if($payment->payment_method === 'razorpay'): ?>
                    <dl class="row small mb-3">
                        <dt class="col-sm-4 text-muted mb-2">Razorpay Order ID</dt>
                        <dd class="col-sm-8 mb-2"><code><?php echo e($payment->razorpay_order_id ?: '—'); ?></code></dd>

                        <dt class="col-sm-4 text-muted mb-2">Razorpay Payment ID</dt>
                        <dd class="col-sm-8 mb-2"><code><?php echo e($payment->razorpay_payment_id ?: '—'); ?></code></dd>

                        <dt class="col-sm-4 text-muted mb-0">Signature Verification</dt>
                        <dd class="col-sm-8 mb-0">
                            <?php if($payment->razorpay_signature): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <i class="bi bi-shield-check me-1"></i>HMAC-SHA256 Verified
                                </span>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                    Not Verified Yet
                                </span>
                            <?php endif; ?>
                        </dd>
                    </dl>
                <?php endif; ?>

                <?php if($payment->collected_at): ?>
                    <div class="alert alert-success-subtle border border-success-subtle small mb-3">
                        <div class="fw-bold text-success mb-1"><i class="bi bi-cash-coin me-1"></i>COD Collection Recorded</div>
                        <div>Collected by: <strong><?php echo e($payment->collectedByAdmin?->name ?? 'Admin #'.$payment->collected_by_admin_id); ?></strong></div>
                        <div>Collected at: <?php echo e($payment->collected_at->format('d M Y, h:i A')); ?></div>
                    </div>
                <?php endif; ?>

                <?php if($payment->status === \App\Models\Payment::STATUS_REFUNDED): ?>
                    <div class="alert alert-info-subtle border border-info-subtle small mb-3">
                        <div class="fw-bold text-info-emphasis mb-1"><i class="bi bi-arrow-counterclockwise me-1"></i>Refund Processed</div>
                        <div>Refund Ref: <code><?php echo e($payment->refund_transaction_id); ?></code></div>
                        <div>Amount: <strong><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $payment->refund_amount, 2)); ?></strong></div>
                        <div>Reason: <?php echo e($payment->refund_reason); ?></div>
                        <div>Processed by: <?php echo e($payment->refundedByAdmin?->name ?? 'Admin #'.$payment->refunded_by_admin_id); ?> on <?php echo e(optional($payment->refunded_at)->format('d M Y, h:i A')); ?></div>
                    </div>
                <?php endif; ?>

                <?php if(! empty($payment->gateway_response)): ?>
                    <div class="small fw-semibold text-muted mb-1">Gateway Response Log</div>
                    <pre class="bg-light border rounded p-3 small mb-0"><?php echo e(json_encode($payment->gateway_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); ?></pre>
                <?php elseif(! $payment->collected_at && $payment->status !== \App\Models\Payment::STATUS_REFUNDED): ?>
                    <p class="text-muted small mb-0">No gateway response payload recorded yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column: Payment Actions (COD Collection, Razorpay Verification, Refund Review) -->
        <div class="col-12 col-lg-5">
            <?php if($payment->canCollectCod()): ?>
                <div class="card card-clean p-4 mb-4">
                    <h6 class="fw-bold mb-2 pb-2 border-bottom">Cash on Delivery Collection</h6>
                    <p class="small text-muted mb-3">
                        Mark this COD payment as collected once cash or doorstep payment has been received from the customer.
                    </p>
                    <button type="button"
                            class="btn btn-emerald w-100 fw-semibold"
                            data-confirm-form="#collect-cod-detail-form"
                            data-confirm-message="Confirm COD collection of <?php echo e($currencySymbol); ?><?php echo e(number_format((float) $payment->amount, 2)); ?>?"
                            data-confirm-btn-class="btn btn-emerald"
                            data-confirm-btn-text="Mark as Collected">
                        <i class="bi bi-cash-coin me-1"></i> Mark COD Payment Collected
                    </button>

                    <form id="collect-cod-detail-form"
                          method="POST"
                          action="<?php echo e(route('admin.payments.collect-cod', $payment)); ?>"
                          class="d-none">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('PATCH'); ?>
                    </form>
                </div>
            <?php endif; ?>

            <?php if($payment->payment_method === 'razorpay' && in_array($payment->status, [\App\Models\Payment::STATUS_PENDING, \App\Models\Payment::STATUS_PROCESSING, \App\Models\Payment::STATUS_FAILED], true)): ?>
                <div class="card card-clean p-4 mb-4">
                    <h6 class="fw-bold mb-2 pb-2 border-bottom">Razorpay Gateway Verification</h6>
                    <div class="alert alert-light border small mb-3">
                        <i class="bi bi-shield-lock text-success me-1"></i>
                        Razorpay payments cannot be marked successful manually. Provide the gateway parameters to verify the HMAC-SHA256 signature on the server.
                    </div>

                    <form method="POST" action="<?php echo e(route('admin.payments.verify-razorpay', $payment)); ?>" novalidate>
                        <?php echo csrf_field(); ?>

                        <div class="mb-2">
                            <label for="razorpay_order_id" class="form-label small fw-semibold">Razorpay Order ID</label>
                            <input
                                type="text"
                                id="razorpay_order_id"
                                name="razorpay_order_id"
                                value="<?php echo e(old('razorpay_order_id', $payment->razorpay_order_id)); ?>"
                                class="form-control form-control-sm <?php $__errorArgs = ['razorpay_order_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                required
                            >
                            <?php $__errorArgs = ['razorpay_order_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <div class="invalid-feedback"><?php echo e($message); ?></div>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div class="mb-2">
                            <label for="razorpay_payment_id" class="form-label small fw-semibold">Razorpay Payment ID</label>
                            <input
                                type="text"
                                id="razorpay_payment_id"
                                name="razorpay_payment_id"
                                value="<?php echo e(old('razorpay_payment_id', $payment->razorpay_payment_id)); ?>"
                                class="form-control form-control-sm <?php $__errorArgs = ['razorpay_payment_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                required
                            >
                            <?php $__errorArgs = ['razorpay_payment_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <div class="invalid-feedback"><?php echo e($message); ?></div>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div class="mb-3">
                            <label for="razorpay_signature" class="form-label small fw-semibold">Gateway Signature</label>
                            <input
                                type="text"
                                id="razorpay_signature"
                                name="razorpay_signature"
                                class="form-control form-control-sm <?php $__errorArgs = ['razorpay_signature'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                required
                            >
                            <?php $__errorArgs = ['razorpay_signature'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <div class="invalid-feedback"><?php echo e($message); ?></div>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <button type="submit" class="btn btn-emerald btn-sm w-100 fw-semibold">
                            <i class="bi bi-shield-check me-1"></i> Verify Signature &amp; Mark Paid
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if($payment->canBeRefunded()): ?>
                <div class="card card-clean p-4">
                    <h6 class="fw-bold mb-2 pb-2 border-bottom">Refund Management</h6>
                    <p class="small text-muted mb-3">
                        <?php if($payment->payment_method === 'razorpay'): ?>
                            Submits a refund request to Razorpay and updates status only after gateway confirmation.
                        <?php else: ?>
                            Records a Cash on Delivery refund transaction reference and updates payment status.
                        <?php endif; ?>
                    </p>

                    <form id="processRefundForm" method="POST" action="<?php echo e(route('admin.payments.refund', $payment)); ?>" novalidate>
                        <?php echo csrf_field(); ?>

                        <div class="mb-3">
                            <label for="refund_amount" class="form-label small fw-semibold">
                                Refund Amount (<?php echo e($currencySymbol); ?>) <span class="text-danger">*</span>
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="0.01"
                                max="<?php echo e($payment->amount); ?>"
                                id="refund_amount"
                                name="refund_amount"
                                value="<?php echo e(old('refund_amount', $payment->amount)); ?>"
                                class="form-control <?php $__errorArgs = ['refund_amount'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                required
                            >
                            <?php $__errorArgs = ['refund_amount'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <div class="invalid-feedback"><?php echo e($message); ?></div>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div class="mb-3">
                            <label for="refund_reason" class="form-label small fw-semibold">
                                Refund Reason <span class="text-danger">*</span>
                            </label>
                            <textarea
                                id="refund_reason"
                                name="refund_reason"
                                rows="3"
                                class="form-control <?php $__errorArgs = ['refund_reason'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                placeholder="Reason for refunding this transaction..."
                                required
                            ><?php echo e(old('refund_reason')); ?></textarea>
                            <?php $__errorArgs = ['refund_reason'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <div class="invalid-feedback"><?php echo e($message); ?></div>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <button type="button"
                                class="btn btn-outline-danger w-100 fw-semibold"
                                data-confirm-form="#processRefundForm"
                                data-confirm-message="Process refund for Payment #<?php echo e($payment->id); ?> (<?php echo e($currencySymbol); ?><?php echo e(number_format((float) $payment->amount, 2)); ?>)? This cannot be undone."
                                data-confirm-btn-class="btn btn-danger"
                                data-confirm-btn-text="Confirm Refund">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Issue Refund
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/admin/payments/show.blade.php ENDPATH**/ ?>