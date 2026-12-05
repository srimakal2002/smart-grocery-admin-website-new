<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use DomainException;

class CouponService
{
    /**
     * Validate a coupon code and calculate the exact server-side discount
     * for a given subtotal (and optional customer).
     *
     * @return array{coupon: Coupon, discount_amount: float}
     */
    public function validateAndCalculate(
        string $code,
        ?User $customer,
        float $subtotal,
        bool $lockForUpdate = false
    ): array {
        $normalizedCode = strtoupper(trim($code));

        if ($normalizedCode === '') {
            throw new DomainException('Please enter a coupon code.');
        }

        $query = Coupon::query()->where('code', $normalizedCode);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        /** @var Coupon|null $coupon */
        $coupon = $query->first();

        if (! $coupon) {
            throw new DomainException('Invalid coupon code.');
        }

        if (! $coupon->is_active) {
            throw new DomainException('This coupon is currently inactive.');
        }

        if ($coupon->isNotStartedYet()) {
            throw new DomainException('This coupon is not active yet. Valid from '.$coupon->starts_at?->format('d M Y, h:i A').'.');
        }

        if ($coupon->isExpired()) {
            throw new DomainException('This coupon has expired.');
        }

        $minOrder = (float) $coupon->min_order_amount;
        if ($subtotal < $minOrder) {
            $currency = (string) Setting::getValue('currency_symbol', '₹');
            throw new DomainException("Minimum order amount of {$currency}".number_format($minOrder, 2).' is required to apply this coupon.');
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw new DomainException('This coupon has reached its maximum usage limit.');
        }

        if ($customer !== null && $coupon->per_customer_limit !== null) {
            $customerUsages = CouponUsage::query()
                ->where('coupon_id', $coupon->id)
                ->where('user_id', $customer->id)
                ->count();

            if ($customerUsages >= $coupon->per_customer_limit) {
                throw new DomainException('You have already reached the per-customer usage limit for this coupon.');
            }
        }

        $discount = $this->calculateDiscount($coupon, $subtotal);

        return [
            'coupon' => $coupon,
            'discount_amount' => $discount,
        ];
    }

    public function calculateDiscount(Coupon $coupon, float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }

        if ($coupon->type === Coupon::TYPE_PERCENTAGE) {
            $discount = round($subtotal * ((float) $coupon->value / 100), 2);

            if ($coupon->max_discount_amount !== null) {
                $discount = min($discount, (float) $coupon->max_discount_amount);
            }

            return round(min($discount, $subtotal), 2);
        }

        return round(min((float) $coupon->value, $subtotal), 2);
    }

    /**
     * Record coupon redemption for an order inside an active DB transaction.
     */
    public function redeemForOrder(Coupon $coupon, User $customer, Order $order, float $discountAmount): CouponUsage
    {
        $alreadyUsedOnOrder = CouponUsage::query()
            ->where('coupon_id', $coupon->id)
            ->where('order_id', $order->id)
            ->exists();

        if ($alreadyUsedOnOrder) {
            throw new DomainException('Coupon has already been applied to this order.');
        }

        $coupon->increment('used_count');

        return CouponUsage::query()->create([
            'coupon_id' => $coupon->id,
            'user_id' => $customer->id,
            'order_id' => $order->id,
            'discount_amount' => round($discountAmount, 2),
            'used_at' => now(),
        ]);
    }
}
