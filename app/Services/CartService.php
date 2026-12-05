<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CartService
{
    /**
     * Load cart map [product_id => quantity] from database for authenticated customers,
     * falling back to session cart for guests.
     *
     * @return array<int, int>
     */
    public function getCartQuantities(?User $user): array
    {
        if (! $user) {
            $sessionCart = session('cart', []);

            return is_array($sessionCart) ? $sessionCart : [];
        }

        $cart = Cart::query()
            ->with('items')
            ->where('user_id', $user->id)
            ->first();

        if (! $cart) {
            // If items were placed into session (e.g. during tests or right before login), sync them into DB.
            $sessionCart = session('cart', []);
            if (is_array($sessionCart) && ! empty($sessionCart)) {
                return $this->syncQuantities($user, $sessionCart, session('applied_coupon_code'));
            }

            return [];
        }

        $quantities = [];
        foreach ($cart->items as $item) {
            $quantities[(int) $item->product_id] = (int) $item->quantity;
        }

        if ($cart->coupon_code && ! session()->has('applied_coupon_code')) {
            session(['applied_coupon_code' => $cart->coupon_code]);
        }

        session(['cart' => $quantities]);

        return $quantities;
    }

    /**
     * Persist cart quantities [product_id => quantity] to DB (for logged-in users) and session.
     *
     * @param  array<int|string, int>  $quantities
     * @return array<int, int>
     */
    public function syncQuantities(?User $user, array $quantities, ?string $couponCode = null): array
    {
        $normalized = [];
        foreach ($quantities as $pid => $qty) {
            $productId = (int) $pid;
            $quantity = (int) $qty;
            if ($productId > 0 && $quantity > 0) {
                $normalized[$productId] = $quantity;
            }
        }

        session(['cart' => $normalized]);

        if (! $user) {
            return $normalized;
        }

        DB::transaction(function () use ($user, $normalized, $couponCode): void {
            $cart = Cart::query()->firstOrCreate(
                ['user_id' => $user->id],
                ['session_id' => session()->getId()]
            );

            $cart->update([
                'session_id' => session()->getId(),
                'coupon_code' => $couponCode ?? $cart->coupon_code,
            ]);

            if (empty($normalized)) {
                $cart->items()->delete();
                $cart->update(['coupon_code' => null]);

                return;
            }

            $products = Product::query()
                ->whereIn('id', array_keys($normalized))
                ->get()
                ->keyBy('id');

            $cart->items()->whereNotIn('product_id', array_keys($normalized))->delete();

            foreach ($normalized as $productId => $qty) {
                $product = $products->get($productId);
                if (! $product) {
                    continue;
                }

                $cart->items()->updateOrCreate(
                    ['product_id' => $productId],
                    [
                        'quantity' => $qty,
                        'unit_price' => $product->effective_price,
                    ]
                );
            }
        });

        return $normalized;
    }

    public function mergeSessionToUser(User $user): void
    {
        $sessionCart = session('cart', []);
        $sessionCoupon = session('applied_coupon_code');

        if (! is_array($sessionCart) || empty($sessionCart)) {
            $this->getCartQuantities($user);

            return;
        }

        $existing = [];
        $cart = Cart::query()->with('items')->where('user_id', $user->id)->first();
        if ($cart) {
            foreach ($cart->items as $item) {
                $existing[(int) $item->product_id] = (int) $item->quantity;
            }
        }

        $productIds = array_unique(array_merge(array_keys($existing), array_map('intval', array_keys($sessionCart))));
        $products = Product::query()
            ->availableInStorefront()
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $merged = [];
        foreach ($productIds as $pid) {
            $product = $products->get($pid);
            if (! $product || $product->stock_quantity <= 0) {
                continue;
            }

            $qty = ($existing[$pid] ?? 0) + (int) ($sessionCart[$pid] ?? 0);
            if ($qty > 0) {
                $merged[$pid] = min($qty, (int) $product->stock_quantity);
            }
        }

        $couponToKeep = is_string($sessionCoupon) && $sessionCoupon !== ''
            ? $sessionCoupon
            : $cart?->coupon_code;

        $this->syncQuantities($user, $merged, $couponToKeep);
        if ($couponToKeep) {
            session(['applied_coupon_code' => $couponToKeep]);
        }
    }

    public function setCouponCode(?User $user, ?string $couponCode): void
    {
        if ($couponCode !== null && $couponCode !== '') {
            session(['applied_coupon_code' => $couponCode]);
        } else {
            session()->forget('applied_coupon_code');
        }

        if ($user) {
            Cart::query()
                ->where('user_id', $user->id)
                ->update(['coupon_code' => $couponCode]);
        }
    }

    public function clearCart(?User $user): void
    {
        session()->forget(['cart', 'applied_coupon_code']);

        if ($user) {
            $cart = Cart::query()->where('user_id', $user->id)->first();
            if ($cart) {
                $cart->items()->delete();
                $cart->update(['coupon_code' => null]);
            }
        }
    }
}
