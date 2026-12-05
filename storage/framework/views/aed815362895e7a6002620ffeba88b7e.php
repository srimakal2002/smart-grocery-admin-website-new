<?php $__env->startSection('title', 'Checkout'); ?>

<?php $__env->startSection('content'); ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-1">Checkout</h3>
            <p class="text-muted small mb-0">
                Confirm your delivery address, payment method, and coupon discount.
                <?php if(!empty($estimatedDeliveryTime)): ?>
                    <span class="text-success fw-medium ms-1">(Est. <?php echo e($estimatedDeliveryTime); ?>)</span>
                <?php endif; ?>
            </p>
        </div>
        <a href="<?php echo e(route('store.cart.index')); ?>" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Cart
        </a>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <form id="checkoutForm" method="POST" action="<?php echo e(route('store.checkout.store')); ?>">
                <?php echo csrf_field(); ?>

                <div class="card-store p-4 mb-4">
                    <h5 class="fw-bold mb-3 pb-2 border-bottom">Delivery Address</h5>

                    <?php if($addresses->isNotEmpty()): ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted text-uppercase">Saved Addresses</label>
                            <div class="vstack gap-2">
                                <?php $__currentLoopData = $addresses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $address): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <label class="border rounded-3 p-3 d-flex align-items-start gap-2 cursor-pointer">
                                        <input
                                            type="radio"
                                            name="address_id"
                                            value="<?php echo e($address->id); ?>"
                                            class="form-check-input mt-1"
                                            <?php echo e((string) old('address_id', $addresses->first()->id) === (string) $address->id ? 'checked' : ''); ?>

                                        >
                                        <div class="small">
                                            <div class="fw-semibold text-dark">
                                                <?php echo e($address->label ?: 'Saved Address'); ?> &mdash; <?php echo e($address->recipient_name); ?>

                                            </div>
                                            <div class="text-muted"><?php echo e($address->formatted_address); ?></div>
                                            <div class="text-muted">Phone: <?php echo e($address->phone); ?></div>
                                        </div>
                                    </label>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                <label class="border rounded-3 p-3 d-flex align-items-center gap-2 cursor-pointer">
                                    <input
                                        type="radio"
                                        name="address_id"
                                        value=""
                                        class="form-check-input mt-0"
                                        <?php echo e(old('address_id') === '' ? 'checked' : ''); ?>

                                    >
                                    <span class="small fw-semibold">Ship to a new delivery address</span>
                                </label>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div id="newAddressFields" class="row g-3 <?php echo e($addresses->isNotEmpty() && old('address_id', $addresses->first()->id) ? 'd-none' : ''); ?>">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small">Recipient Name</label>
                            <input type="text" name="recipient_name" value="<?php echo e(old('recipient_name', $customer->name)); ?>"
                                   class="form-control <?php $__errorArgs = ['recipient_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                            <?php $__errorArgs = ['recipient_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small">Phone Number</label>
                            <input type="text" name="phone" value="<?php echo e(old('phone', $customer->phone)); ?>"
                                   class="form-control <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                            <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Address Line 1</label>
                            <input type="text" name="address_line_1" value="<?php echo e(old('address_line_1')); ?>"
                                   class="form-control <?php $__errorArgs = ['address_line_1'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                            <?php $__errorArgs = ['address_line_1'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Address Line 2 (Optional)</label>
                            <input type="text" name="address_line_2" value="<?php echo e(old('address_line_2')); ?>" class="form-control">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold small">City</label>
                            <input type="text" name="city" value="<?php echo e(old('city')); ?>"
                                   class="form-control <?php $__errorArgs = ['city'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                            <?php $__errorArgs = ['city'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold small">State</label>
                            <input type="text" name="state" value="<?php echo e(old('state')); ?>"
                                   class="form-control <?php $__errorArgs = ['state'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                            <?php $__errorArgs = ['state'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold small">Postal Code</label>
                            <input type="text" name="postal_code" value="<?php echo e(old('postal_code')); ?>"
                                   class="form-control <?php $__errorArgs = ['postal_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                            <?php $__errorArgs = ['postal_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </div>
                </div>

                <div class="card-store p-4">
                    <h5 class="fw-bold mb-3 pb-2 border-bottom">Payment Method &amp; Notes</h5>

                    <?php
                        $defaultMethod = old('payment_method', $codEnabled ? 'cod' : ($razorpayEnabled ? 'razorpay' : ''));
                    ?>

                    <div class="row g-3 mb-3">
                        <?php if($codEnabled): ?>
                            <div class="col-12 col-md-6">
                                <label class="border rounded-3 p-3 d-flex align-items-center gap-2">
                                    <input type="radio" name="payment_method" value="cod" class="form-check-input mt-0"
                                           <?php echo e($defaultMethod === 'cod' ? 'checked' : ''); ?>>
                                    <div>
                                        <div class="fw-semibold small">Cash on Delivery</div>
                                        <div class="text-muted" style="font-size: 0.78rem;">Pay when groceries arrive</div>
                                    </div>
                                </label>
                            </div>
                        <?php endif; ?>

                        <?php if($razorpayEnabled): ?>
                            <div class="col-12 col-md-6">
                                <label class="border rounded-3 p-3 d-flex align-items-center gap-2">
                                    <input type="radio" name="payment_method" value="razorpay" class="form-check-input mt-0"
                                           <?php echo e($defaultMethod === 'razorpay' ? 'checked' : ''); ?>>
                                    <div>
                                        <div class="fw-semibold small">Razorpay Online</div>
                                        <div class="text-muted" style="font-size: 0.78rem;">UPI, Cards, Netbanking</div>
                                    </div>
                                </label>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php $__errorArgs = ['payment_method'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <div class="text-danger small mb-3"><?php echo e($message); ?></div>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

                    <div>
                        <label for="orderNotes" class="form-label fw-semibold small">Delivery Instructions (Optional)</label>
                        <textarea id="orderNotes" name="notes" rows="2" class="form-control"
                                  placeholder="e.g., Leave package at security desk..."><?php echo e(old('notes')); ?></textarea>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card-store p-4 mb-4">
                <h6 class="fw-bold mb-3">Promo Code</h6>

                <?php if($appliedCoupon): ?>
                    <div class="alert alert-success py-2 px-3 d-flex justify-content-between align-items-center mb-3">
                        <div class="small">
                            <i class="bi bi-ticket-perforated-fill me-1"></i>
                            Applied: <strong><?php echo e($appliedCoupon->code); ?></strong>
                        </div>
                        <form method="POST" action="<?php echo e(route('store.cart.coupon.remove')); ?>">
                            <?php echo csrf_field(); ?>
                            <?php echo method_field('DELETE'); ?>
                            <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none p-0 fw-semibold">
                                Remove
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo e(route('store.cart.coupon.apply')); ?>">
                    <?php echo csrf_field(); ?>
                    <div class="input-group">
                        <input
                            type="text"
                            name="coupon_code"
                            value="<?php echo e(old('coupon_code')); ?>"
                            class="form-control text-uppercase <?php $__errorArgs = ['coupon_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                            placeholder="Enter coupon code"
                            required
                        >
                        <button type="submit" class="btn btn-outline-success fw-semibold">Apply</button>
                    </div>
                    <?php $__errorArgs = ['coupon_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <div class="text-danger small mt-1"><?php echo e($message); ?></div>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </form>
            </div>

            <div class="card-store p-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Order Summary</h6>

                <div class="vstack gap-2 mb-3 small">
                    <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="d-flex justify-content-between">
                            <span><?php echo e($item['product']->name); ?> &times; <?php echo e($item['quantity']); ?></span>
                            <span class="fw-medium"><?php echo e($currencySymbol); ?><?php echo e(number_format($item['line_total'], 2)); ?></span>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>

                <div class="border-top pt-3 small">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span><?php echo e($currencySymbol); ?><?php echo e(number_format($subtotal, 2)); ?></span>
                    </div>
                    <?php if($discountAmount > 0): ?>
                        <div class="d-flex justify-content-between mb-2 text-success fw-semibold">
                            <span>Coupon Discount (<?php echo e($appliedCoupon?->code); ?>)</span>
                            <span>-<?php echo e($currencySymbol); ?><?php echo e(number_format($discountAmount, 2)); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Delivery Charge</span>
                        <span>
                            <?php if($qualifiesForFreeDelivery): ?>
                                <span class="text-success fw-semibold">FREE</span>
                            <?php else: ?>
                                <?php echo e($currencySymbol); ?><?php echo e(number_format($deliveryCharge, 2)); ?>

                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <div class="d-flex justify-content-between pt-3 border-top mb-4">
                    <span class="fw-bold">Grand Total</span>
                    <span class="fw-bold fs-5 text-success"><?php echo e($currencySymbol); ?><?php echo e(number_format($total, 2)); ?></span>
                </div>

                <button type="submit" form="checkoutForm" class="btn btn-emerald w-100 fw-semibold py-2">
                    <i class="bi bi-lock-fill me-1"></i> Place Order
                </button>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const addressRadios = document.querySelectorAll('input[name="address_id"]');
    const newFields = document.getElementById('newAddressFields');
    if (addressRadios.length > 0 && newFields) {
        const toggleAddressFields = () => {
            const selected = document.querySelector('input[name="address_id"]:checked');
            const showNew = !selected || selected.value === '';
            newFields.classList.toggle('d-none', !showNew);
        };
        addressRadios.forEach((radio) => radio.addEventListener('change', toggleAddressFields));
        toggleAddressFields();
    }
});
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/store/checkout/index.blade.php ENDPATH**/ ?>