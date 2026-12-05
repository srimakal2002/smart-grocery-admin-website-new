<?php $__env->startSection('title', 'Complete Razorpay Payment'); ?>

<?php $__env->startSection('content'); ?>
    <div class="row justify-content-center">
        <div class="col-12 col-lg-7">
            <div class="card-store p-4 p-lg-5">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                    <div>
                        <h4 class="fw-bold mb-1">Razorpay Online Payment</h4>
                        <div class="small text-muted">Order #<?php echo e($order->order_number); ?></div>
                    </div>
                    <span class="fs-4 fw-bold text-success">
                        <?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->total_amount, 2)); ?>

                    </span>
                </div>

                <div class="alert alert-light border small mb-4">
                    <i class="bi bi-shield-lock-fill text-success me-1"></i>
                    Payments are verified server-side using HMAC-SHA256 signature validation before your order is marked paid.
                </div>

                <?php if($razorpayKeyId): ?>
                    <div class="mb-4">
                        <button type="button" id="launchRazorpayBtn" class="btn btn-emerald w-100 fw-semibold py-2">
                            <i class="bi bi-credit-card me-1"></i> Pay <?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->total_amount, 2)); ?> with Razorpay
                        </button>
                    </div>
                <?php endif; ?>

                <form id="razorpayVerifyForm" method="POST" action="<?php echo e(route('store.checkout.razorpay.verify', $order)); ?>">
                    <?php echo csrf_field(); ?>

                    <h6 class="fw-bold mb-3 small text-uppercase text-muted">Gateway Verification Reference</h6>

                    <div class="mb-3">
                        <label for="rzpOrderId" class="form-label small fw-semibold">Razorpay Order ID</label>
                        <input
                            type="text"
                            id="rzpOrderId"
                            name="razorpay_order_id"
                            value="<?php echo e(old('razorpay_order_id', $order->payment?->razorpay_order_id)); ?>"
                            class="form-control <?php $__errorArgs = ['razorpay_order_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                            placeholder="order_XXXXXXXXXXXXXX"
                            required
                        >
                        <?php $__errorArgs = ['razorpay_order_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>

                    <div class="mb-3">
                        <label for="rzpPaymentId" class="form-label small fw-semibold">Razorpay Payment ID</label>
                        <input
                            type="text"
                            id="rzpPaymentId"
                            name="razorpay_payment_id"
                            value="<?php echo e(old('razorpay_payment_id', $order->payment?->razorpay_payment_id)); ?>"
                            class="form-control <?php $__errorArgs = ['razorpay_payment_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                            placeholder="pay_XXXXXXXXXXXXXX"
                            required
                        >
                        <?php $__errorArgs = ['razorpay_payment_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>

                    <div class="mb-4">
                        <label for="rzpSignature" class="form-label small fw-semibold">Razorpay Signature</label>
                        <input
                            type="text"
                            id="rzpSignature"
                            name="razorpay_signature"
                            value="<?php echo e(old('razorpay_signature')); ?>"
                            class="form-control <?php $__errorArgs = ['razorpay_signature'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                            placeholder="64-character HMAC-SHA256 signature"
                            required
                        >
                        <?php $__errorArgs = ['razorpay_signature'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>

                    <div class="d-flex flex-wrap gap-2 justify-content-between">
                        <a href="<?php echo e(route('store.account.orders.show', $order)); ?>" class="btn btn-light border">
                            Pay Later / View Order
                        </a>
                        <button type="submit" class="btn btn-outline-success fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i> Verify &amp; Confirm Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php if($razorpayKeyId): ?>
    <?php $__env->startPush('scripts'); ?>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('launchRazorpayBtn');
        const form = document.getElementById('razorpayVerifyForm');
        if (!btn || !form || typeof Razorpay === 'undefined') return;

        btn.addEventListener('click', () => {
            const options = {
                key: <?php echo json_encode($razorpayKeyId, 15, 512) ?>,
                amount: <?php echo e((int) round((float) $order->total_amount * 100)); ?>,
                currency: 'INR',
                name: <?php echo json_encode($siteSettings['site_name'] ?? 'FreshMart Smart Grocery', 15, 512) ?>,
                description: <?php echo json_encode('Order #' . $order->order_number, 15, 512) ?>,
                prefill: {
                    name: <?php echo json_encode(Auth::guard('web')->user()?->name ?? '', 15, 512) ?>,
                    email: <?php echo json_encode(Auth::guard('web')->user()?->email ?? '', 15, 512) ?>,
                    contact: <?php echo json_encode(Auth::guard('web')->user()?->phone ?? '', 15, 512) ?>
                },
                theme: { color: '#16a34a' },
                handler: function (response) {
                    document.getElementById('rzpOrderId').value = response.razorpay_order_id || <?php echo json_encode('order_' . $order->order_number, 15, 512) ?>;
                    document.getElementById('rzpPaymentId').value = response.razorpay_payment_id || '';
                    document.getElementById('rzpSignature').value = response.razorpay_signature || '';
                    form.submit();
                }
            };
            const rzp = new Razorpay(options);
            rzp.open();
        });
    });
    </script>
    <?php $__env->stopPush(); ?>
<?php endif; ?>

<?php echo $__env->make('store.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/store/checkout/razorpay.blade.php ENDPATH**/ ?>