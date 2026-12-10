<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    /**
     * Place a new customer order inside a DB transaction, validating stock
     * and atomically deducting inventory once without allowing negative stock.
     *
     * @param  array<int, array{product_id: int, quantity: int}>  $lineItems
     */
    public function placeOrder(
        User $customer,
        array $lineItems,
        array $shippingAddress,
        string $paymentMethod = 'cod',
        float $discountAmount = 0.0,
        float $deliveryCharge = 0.0,
        ?int $couponId = null,
        ?string $notes = null,
        ?string $couponCode = null,
    ): Order {
        if (empty($lineItems)) {
            throw new DomainException('An order must contain at least one item.');
        }

        return DB::transaction(function () use (
            $customer,
            $lineItems,
            $shippingAddress,
            $paymentMethod,
            $discountAmount,
            $deliveryCharge,
            $couponId,
            $notes,
            $couponCode
        ) {
            $subtotal = 0.0;
            $preparedItems = [];

            // Aggregate quantities per product_id so duplicate line items cannot bypass stock checks
            $aggregatedQuantities = [];
            foreach ($lineItems as $item) {
                $pid = (int) $item['product_id'];
                $qty = (int) $item['quantity'];
                if ($qty <= 0) {
                    throw new DomainException('Item quantity must be at least 1.');
                }
                $aggregatedQuantities[$pid] = ($aggregatedQuantities[$pid] ?? 0) + $qty;
            }

            ksort($aggregatedQuantities);

            foreach ($aggregatedQuantities as $productId => $qty) {
                $product = Product::query()->with('category')->whereKey($productId)->lockForUpdate()->first();

                if (! $product || $product->status !== 'active' || $product->category?->status !== 'active') {
                    throw new DomainException('One or more requested products are unavailable.');
                }

                if ($product->stock_quantity < $qty) {
                    throw new DomainException("Insufficient stock for \"{$product->name}\". Available: {$product->stock_quantity}.");
                }

                $unitPrice = $product->effective_price;
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;

                $product->decrement('stock_quantity', $qty);

                $preparedItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'total_price' => $lineTotal,
                ];
            }

            $appliedCoupon = null;
            if ($couponCode !== null && trim($couponCode) !== '') {
                $couponResult = app(CouponService::class)->validateAndCalculate(
                    $couponCode,
                    $customer,
                    $subtotal,
                    lockForUpdate: true
                );
                $appliedCoupon = $couponResult['coupon'];
                $couponId = $appliedCoupon->id;
                $discountAmount = $couponResult['discount_amount'];
            }

            $totalAmount = max(0, round($subtotal - $discountAmount + $deliveryCharge, 2));

            $order = Order::query()->create([
                'order_number' => 'ORD-'.strtoupper(Str::random(8)),
                'user_id' => $customer->id,
                'coupon_id' => $couponId,
                'subtotal' => round($subtotal, 2),
                'discount_amount' => round($discountAmount, 2),
                'delivery_charge' => round($deliveryCharge, 2),
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'payment_status' => 'pending',
                'order_status' => Order::STATUS_PENDING,
                'shipping_address_snapshot' => $shippingAddress,
                'notes' => $notes,
                'ordered_at' => now(),
            ]);

            foreach ($preparedItems as $item) {
                $order->items()->create($item);
            }

            if ($appliedCoupon !== null) {
                app(CouponService::class)->redeemForOrder($appliedCoupon, $customer, $order, $discountAmount);
            }

            Payment::query()->create([
                'order_id' => $order->id,
                'user_id' => $customer->id,
                'transaction_id' => $paymentMethod === 'cod' ? 'COD-'.$order->order_number : null,
                'payment_method' => $paymentMethod,
                'amount' => $totalAmount,
                'status' => 'pending',
            ]);

            return $order->load(['items', 'payment', 'user', 'coupon']);
        });
    }

    /**
     * Transition an order to a new status inside a DB transaction.
     * Restores product stock atomically when an eligible order is cancelled.
     */
    public function updateStatus(Order $order, string $newStatus): Order
    {
        if (! in_array($newStatus, Order::STATUSES, true)) {
            throw new DomainException('Invalid order status.');
        }

        return DB::transaction(function () use ($order, $newStatus) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->with(['items', 'payment'])
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentStatus = $lockedOrder->order_status;

            if ($currentStatus === $newStatus) {
                return $lockedOrder;
            }

            if ($currentStatus === Order::STATUS_CANCELLED) {
                throw new DomainException('Cancelled orders cannot be reopened or modified.');
            }

            if (in_array($currentStatus, [Order::STATUS_DELIVERED, Order::STATUS_RETURNED], true)) {
                throw new DomainException('Delivered or returned orders cannot be changed to another status.');
            }

            if ($newStatus === Order::STATUS_CANCELLED) {
                // Restore stock atomically for every item still linked to a product
                foreach ($lockedOrder->items as $item) {
                    if ($item->product_id === null) {
                        continue;
                    }

                    $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->first();
                    if ($product) {
                        $product->increment('stock_quantity', (int) $item->quantity);
                    }
                }

                if ($lockedOrder->payment_status === 'paid') {
                    $lockedOrder->payment_status = 'refunded';
                    if ($lockedOrder->payment) {
                        $lockedOrder->payment->update(['status' => 'refunded']);
                    }
                }
            }

            $lockedOrder->order_status = $newStatus;
            $lockedOrder->save();

            return $lockedOrder->fresh(['items', 'payment', 'user']);
        });
    }
}
