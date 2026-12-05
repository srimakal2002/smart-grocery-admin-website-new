<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\ApplyCouponRequest;
use App\Models\Coupon;
use App\Models\Product;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\WebsiteSettingsService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(CouponService $couponService, CartService $cartService): View
    {
        $summary = $this->buildCartSummary($couponService, $cartService);

        return view('store.cart.index', $summary);
    }

    public function add(Request $request, CartService $cartService): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $product = Product::query()
            ->availableInStorefront()
            ->whereKey((int) $validated['product_id'])
            ->first();

        if (! $product) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'This product is currently unavailable.'], 422);
            }

            return back()->with('error', 'This product is currently unavailable.');
        }

        $customer = Auth::guard('web')->user();
        $cart = $cartService->getCartQuantities($customer);
        $requestedQty = (int) ($validated['quantity'] ?? 1);
        $newQty = (int) ($cart[$product->id] ?? 0) + $requestedQty;

        if ($product->stock_quantity < $newQty) {
            $message = "Insufficient stock for \"{$product->name}\". Only {$product->stock_quantity} available.";

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $cart[$product->id] = $newQty;
        $cartService->syncQuantities($customer, $cart, session('applied_coupon_code'));

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => "\"{$product->name}\" added to your cart.",
                'cart_count' => array_sum($cart),
            ]);
        }

        return back()->with('success', "\"{$product->name}\" added to your cart.");
    }

    public function update(Request $request, CartService $cartService): RedirectResponse
    {
        $validated = $request->validate([
            'quantities' => ['required', 'array'],
            'quantities.*' => ['required', 'integer', 'min:0', 'max:500'],
        ]);

        $customer = Auth::guard('web')->user();
        $cart = $cartService->getCartQuantities($customer);
        $products = Product::query()
            ->availableInStorefront()
            ->whereIn('id', array_keys($validated['quantities']))
            ->get()
            ->keyBy('id');

        foreach ($validated['quantities'] as $productId => $qty) {
            $pid = (int) $productId;
            $qty = (int) $qty;

            if ($qty <= 0 || ! $products->has($pid)) {
                unset($cart[$pid]);
                continue;
            }

            $product = $products->get($pid);
            if ($qty > $product->stock_quantity) {
                return back()->with('error', "Only {$product->stock_quantity} units available for \"{$product->name}\".");
            }

            $cart[$pid] = $qty;
        }

        $cart = $cartService->syncQuantities($customer, $cart, session('applied_coupon_code'));

        if (empty($cart)) {
            $cartService->setCouponCode($customer, null);
        }

        return redirect()->route('store.cart.index')->with('success', 'Cart updated.');
    }

    public function remove(Product $product, CartService $cartService): RedirectResponse
    {
        $customer = Auth::guard('web')->user();
        $cart = $cartService->getCartQuantities($customer);
        unset($cart[$product->id]);
        $cart = $cartService->syncQuantities($customer, $cart, session('applied_coupon_code'));

        if (empty($cart)) {
            $cartService->setCouponCode($customer, null);
        }

        return redirect()->route('store.cart.index')->with('success', "\"{$product->name}\" removed from cart.");
    }

    public function applyCoupon(ApplyCouponRequest $request, CouponService $couponService, CartService $cartService): RedirectResponse|JsonResponse
    {
        $summary = $this->buildCartSummary($couponService, $cartService, skipCouponValidation: true);

        if (empty($summary['items'])) {
            $message = 'Your cart is empty. Add grocery items before applying a coupon.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $code = $request->validated('coupon_code');
        $customer = Auth::guard('web')->user();

        try {
            $result = $couponService->validateAndCalculate(
                $code,
                $customer,
                (float) $summary['subtotal']
            );

            /** @var Coupon $coupon */
            $coupon = $result['coupon'];
            $discountAmount = (float) $result['discount_amount'];
            $deliveryCharge = (float) $summary['deliveryCharge'];
            $totalAmount = max(0, round($summary['subtotal'] - $discountAmount + $deliveryCharge, 2));

            $cartService->setCouponCode($customer, $coupon->code);

            $currencySymbol = $summary['currencySymbol'];
            $message = "Coupon \"{$coupon->code}\" applied! You saved {$currencySymbol}".number_format($discountAmount, 2).'.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'coupon' => [
                        'code' => $coupon->code,
                        'description' => $coupon->description,
                        'type' => $coupon->type,
                    ],
                    'currency_symbol' => $currencySymbol,
                    'subtotal' => round((float) $summary['subtotal'], 2),
                    'discount_amount' => round($discountAmount, 2),
                    'delivery_charge' => round($deliveryCharge, 2),
                    'total_amount' => $totalAmount,
                ]);
            }

            return back()->with('success', $message);
        } catch (DomainException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()
                ->withErrors(['coupon_code' => $e->getMessage()])
                ->with('error', $e->getMessage())
                ->withInput();
        }
    }

    public function removeCoupon(Request $request, CouponService $couponService, CartService $cartService): RedirectResponse|JsonResponse
    {
        $cartService->setCouponCode(Auth::guard('web')->user(), null);

        $summary = $this->buildCartSummary($couponService, $cartService, skipCouponValidation: true);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Coupon removed.',
                'currency_symbol' => $summary['currencySymbol'],
                'subtotal' => round((float) $summary['subtotal'], 2),
                'discount_amount' => 0.0,
                'delivery_charge' => round((float) $summary['deliveryCharge'], 2),
                'total_amount' => round((float) $summary['total'], 2),
            ]);
        }

        return back()->with('success', 'Coupon removed.');
    }

    /**
     * Build server-side cart items, subtotal, delivery rules, coupon validation, and final total.
     *
     * @return array<string, mixed>
     */
    public function buildCartSummary(
        CouponService $couponService,
        ?CartService $cartService = null,
        bool $skipCouponValidation = false
    ): array {
        $cartService ??= app(CartService::class);
        $customer = Auth::guard('web')->user();
        $cart = $cartService->getCartQuantities($customer);
        $settingsService = app(WebsiteSettingsService::class);
        $currencySymbol = (string) $settingsService->get('currency_symbol', '₹');

        $productIds = array_keys(is_array($cart) ? $cart : []);
        $products = empty($productIds)
            ? collect()
            : Product::query()
                ->availableInStorefront()
                ->with('primaryImage')
                ->whereIn('id', $productIds)
                ->get()
                ->keyBy('id');

        $items = [];
        $subtotal = 0.0;
        $cleanedCart = [];

        foreach ($cart as $productId => $qty) {
            $pid = (int) $productId;
            $qty = (int) $qty;
            $product = $products->get($pid);

            if (! $product || $qty <= 0) {
                continue;
            }

            $unitPrice = $product->effective_price;
            $lineTotal = round($unitPrice * $qty, 2);
            $subtotal += $lineTotal;
            $cleanedCart[$pid] = $qty;

            $items[] = [
                'product' => $product,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ];
        }

        if ($cleanedCart !== $cart) {
            $cartService->syncQuantities($customer, $cleanedCart, session('applied_coupon_code'));
        }

        $deliveryEnabled = $settingsService->isDeliveryEnabled();
        $freeDeliveryMinAmount = max(0.0, (float) $settingsService->get('free_delivery_min_amount', 0));
        $minOrderAmount = $settingsService->getMinimumOrderAmount();
        $estimatedDeliveryTime = (string) $settingsService->get('estimated_delivery_time', '');
        $deliveryCharge = empty($items) ? 0.0 : $settingsService->calculateDeliveryCharge($subtotal);
        $qualifiesForFreeDelivery = ! empty($items)
            && $deliveryEnabled
            && $freeDeliveryMinAmount > 0
            && $subtotal >= $freeDeliveryMinAmount;
        $belowMinimumOrder = ! empty($items) && $minOrderAmount > 0 && $subtotal < $minOrderAmount;

        $appliedCoupon = null;
        $discountAmount = 0.0;
        $couponNotice = null;

        $appliedCode = session('applied_coupon_code');
        if (! $skipCouponValidation && ! empty($items) && is_string($appliedCode) && $appliedCode !== '') {
            try {
                $result = $couponService->validateAndCalculate(
                    $appliedCode,
                    $customer,
                    $subtotal
                );
                $appliedCoupon = $result['coupon'];
                $discountAmount = (float) $result['discount_amount'];
            } catch (DomainException $e) {
                $cartService->setCouponCode($customer, null);
                $couponNotice = $e->getMessage();
            }
        } elseif (empty($items)) {
            $cartService->setCouponCode($customer, null);
        }

        $total = max(0, round($subtotal - $discountAmount + $deliveryCharge, 2));

        return [
            'items' => $items,
            'subtotal' => round($subtotal, 2),
            'deliveryCharge' => round($deliveryCharge, 2),
            'deliveryEnabled' => $deliveryEnabled,
            'freeDeliveryMinAmount' => round($freeDeliveryMinAmount, 2),
            'qualifiesForFreeDelivery' => $qualifiesForFreeDelivery,
            'minOrderAmount' => round($minOrderAmount, 2),
            'belowMinimumOrder' => $belowMinimumOrder,
            'estimatedDeliveryTime' => $estimatedDeliveryTime,
            'appliedCoupon' => $appliedCoupon,
            'discountAmount' => round($discountAmount, 2),
            'total' => $total,
            'currencySymbol' => $currencySymbol,
            'couponNotice' => $couponNotice,
        ];
    }
}
