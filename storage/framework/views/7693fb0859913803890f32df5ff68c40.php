<?php $__env->startSection('title', 'Order #'.$order->order_number); ?>
<?php $__env->startSection('page_title', 'Order Details'); ?>
<?php $__env->startSection('page_subtitle', 'Order #'.$order->order_number.' (ID: '.$order->id.')'); ?>

<?php $__env->startSection('content'); ?>
    <!-- Top Action Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-bold mb-0">Order #<?php echo e($order->order_number); ?></h4>
                <span class="badge <?php echo e($order->status_badge_class); ?>"><?php echo e($order->status_label); ?></span>
            </div>
            <div class="small text-muted">
                Order ID: <strong class="text-dark">#<?php echo e($order->id); ?></strong>
                &middot; Placed on <?php echo e(optional($order->ordered_at)->format('d M Y, h:i A')); ?>

            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="<?php echo e(route('admin.orders.invoice', $order)); ?>" class="btn btn-outline-success btn-sm">
                <i class="bi bi-printer me-1"></i> Print Invoice
            </a>
            <a href="<?php echo e(route('admin.orders.invoice.download', $order)); ?>" class="btn btn-emerald btn-sm">
                <i class="bi bi-file-earmark-pdf me-1"></i> Download PDF
            </a>
            <a href="<?php echo e(route('admin.orders.index')); ?>" class="btn btn-light border btn-sm">
                <i class="bi bi-arrow-left me-1"></i> All Orders
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left Column: Ordered Products & Pricing Breakdown -->
        <div class="col-12 col-lg-8">
            <div class="card card-clean overflow-hidden mb-4">
                <div class="p-3 p-md-4 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0">Ordered Products</h6>
                        <small class="text-muted"><?php echo e($order->items->count()); ?> <?php echo e(Str::plural('line item', $order->items->count())); ?></small>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-clean mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Product</th>
                                <th>SKU</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end pe-4">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-3">
                                            <?php if($item->product?->primary_image_url): ?>
                                                <img
                                                    src="<?php echo e($item->product->primary_image_url); ?>"
                                                    alt="<?php echo e($item->product_name); ?>"
                                                    class="rounded border object-fit-cover flex-shrink-0"
                                                    style="width: 46px; height: 46px;"
                                                >
                                            <?php else: ?>
                                                <div class="rounded bg-success-subtle text-success d-flex align-items-center justify-content-center border border-success-subtle flex-shrink-0"
                                                     style="width: 46px; height: 46px;">
                                                    <i class="bi bi-box-seam"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="fw-semibold text-dark"><?php echo e($item->product_name); ?></div>
                                                <?php if($item->product): ?>
                                                    <a href="<?php echo e(route('admin.products.show', $item->product)); ?>" class="small text-success text-decoration-none">
                                                        View Product
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><code class="small bg-light px-2 py-1 rounded border"><?php echo e($item->sku); ?></code></td>
                                    <td class="text-end"><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $item->unit_price, 2)); ?></td>
                                    <td class="text-center fw-semibold"><?php echo e($item->quantity); ?></td>
                                    <td class="text-end pe-4 fw-bold"><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $item->total_price, 2)); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                        <tfoot class="bg-light border-top">
                            <tr>
                                <td colspan="4" class="text-end text-muted small">Subtotal</td>
                                <td class="text-end pe-4 fw-semibold"><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->subtotal, 2)); ?></td>
                            </tr>
                            <tr>
                                <td colspan="4" class="text-end text-muted small">
                                    Discount
                                    <?php if($order->coupon): ?>
                                        <span class="badge bg-success-subtle text-success ms-1"><?php echo e($order->coupon->code); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4 text-success fw-semibold">-<?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->discount_amount, 2)); ?></td>
                            </tr>
                            <tr>
                                <td colspan="4" class="text-end text-muted small">Delivery Charges</td>
                                <td class="text-end pe-4 fw-semibold"><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->delivery_charge, 2)); ?></td>
                            </tr>
                            <tr>
                                <td colspan="4" class="text-end fw-bold fs-6">Grand Total</td>
                                <td class="text-end pe-4 fw-bold fs-6 text-success"><?php echo e($currencySymbol); ?><?php echo e(number_format((float) $order->total_amount, 2)); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <?php if($order->notes): ?>
                <div class="card card-clean p-4">
                    <h6 class="fw-bold mb-2"><i class="bi bi-chat-left-text text-success me-2"></i>Customer Order Notes</h6>
                    <p class="text-muted small mb-0"><?php echo e($order->notes); ?></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right Column: Status Management, Customer Info, Address, Payment -->
        <div class="col-12 col-lg-4">
            <!-- Order Status Update -->
            <div class="card card-clean p-4 mb-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Order Status Management</h6>

                <?php if(in_array($order->order_status, [\App\Models\Order::STATUS_DELIVERED, \App\Models\Order::STATUS_RETURNED, \App\Models\Order::STATUS_CANCELLED], true)): ?>
                    <div class="alert alert-light border small mb-0">
                        <i class="bi bi-lock me-1 text-muted"></i>
                        This order is marked as <strong><?php echo e($order->status_label); ?></strong> and is in a final state.
                    </div>
                <?php else: ?>
                    <form method="POST" action="<?php echo e(route('admin.orders.update-status', $order)); ?>" data-order-status-form>
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('PATCH'); ?>

                        <div class="mb-3">
                            <label for="order_status" class="form-label small fw-semibold">Update Order Status</label>
                            <select id="order_status" name="order_status" class="form-select <?php $__errorArgs = ['order_status'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required>
                                <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $statusOption): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($statusOption); ?>" <?php echo e($order->order_status === $statusOption ? 'selected' : ''); ?>>
                                        <?php echo e(ucwords(str_replace('_', ' ', $statusOption))); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                            <?php $__errorArgs = ['order_status'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <div class="invalid-feedback"><?php echo e($message); ?></div>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            <div class="form-text">
                                Cancelling an order automatically restores product stock quantities.
                            </div>
                        </div>

                        <button type="submit" class="btn btn-emerald w-100 fw-semibold">
                            <i class="bi bi-arrow-repeat me-1"></i> Update Order Status
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Customer & Delivery Address -->
            <div class="card card-clean p-4 mb-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Customer &amp; Delivery Address</h6>
                <dl class="row small mb-0">
                    <dt class="col-4 text-muted mb-2">Name</dt>
                    <dd class="col-8 fw-semibold mb-2">
                        <?php if($order->user): ?>
                            <a href="<?php echo e(route('admin.customers.show', $order->user)); ?>" class="text-success text-decoration-none">
                                <?php echo e($order->user->name); ?>

                            </a>
                        <?php else: ?>
                            Guest Customer
                        <?php endif; ?>
                    </dd>

                    <dt class="col-4 text-muted mb-2">Email</dt>
                    <dd class="col-8 mb-2"><?php echo e($order->user?->email ?? 'N/A'); ?></dd>

                    <dt class="col-4 text-muted mb-2">Phone</dt>
                    <dd class="col-8 mb-2">
                        <?php echo e($order->user?->phone ?? ($order->shipping_address_snapshot['phone'] ?? 'Not provided')); ?>

                    </dd>

                    <dt class="col-4 text-muted mb-0">Delivery To</dt>
                    <dd class="col-8 mb-0 text-muted">
                        <?php if(! empty($order->shipping_address_snapshot['recipient_name'])): ?>
                            <div class="fw-semibold text-dark"><?php echo e($order->shipping_address_snapshot['recipient_name']); ?></div>
                        <?php endif; ?>
                        <?php echo e($order->formatted_shipping_address ?: 'No address snapshot recorded.'); ?>

                    </dd>
                </dl>
            </div>

            <!-- Payment Information -->
            <div class="card card-clean p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h6 class="fw-bold mb-0">Payment Information</h6>
                    <span class="badge <?php echo e($order->payment_status_badge_class); ?>">
                        <?php echo e(ucfirst((string) $order->payment_status)); ?>

                    </span>
                </div>

                <dl class="row small mb-0">
                    <dt class="col-5 text-muted mb-2">Method</dt>
                    <dd class="col-7 fw-semibold text-uppercase mb-2"><?php echo e($order->payment_method); ?></dd>

                    <dt class="col-5 text-muted mb-2">Transaction ID</dt>
                    <dd class="col-7 mb-2">
                        <?php if($order->payment?->transaction_id): ?>
                            <code><?php echo e($order->payment->transaction_id); ?></code>
                        <?php else: ?>
                            <span class="text-muted">Pending</span>
                        <?php endif; ?>
                    </dd>

                    <dt class="col-5 text-muted mb-2">Payment Date</dt>
                    <dd class="col-7 mb-2">
                        <?php echo e($order->payment?->paid_at ? $order->payment->paid_at->format('d M Y, h:i A') : 'Not settled yet'); ?>

                    </dd>

                    <?php if($order->payment_method === 'razorpay'): ?>
                        <dt class="col-5 text-muted mb-2">Razorpay Order</dt>
                        <dd class="col-7 mb-2"><code><?php echo e($order->payment?->razorpay_order_id ?? '—'); ?></code></dd>

                        <dt class="col-5 text-muted mb-0">Verification</dt>
                        <dd class="col-7 mb-0">
                            <?php if($order->payment?->razorpay_signature): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <i class="bi bi-shield-check me-1"></i>Server Verified
                                </span>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                    Unverified
                                </span>
                            <?php endif; ?>
                        </dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/admin/orders/show.blade.php ENDPATH**/ ?>