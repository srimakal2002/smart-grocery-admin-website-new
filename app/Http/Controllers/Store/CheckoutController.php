<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\CheckoutRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\OrderService;
use App\Services\PaymentVerificationService;
use App\Services\WebsiteSettingsService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(
        CartController $cartController,
        CouponService $couponService,
        CartService $cartService,
        WebsiteSettingsService $settingsService
    ): View|RedirectResponse {
        $summary = $cartController->buildCartSummary($couponService, $cartService);

        if (empty($summary['items'])) {
            return redirect()->route('store.cart.index')
                ->with('error', 'Your cart is empty. Please add products before checking out.');
        }

        if (! $summary['deliveryEnabled']) {
            return redirect()->route('store.cart.index')
                ->with('error', 'Delivery service is currently disabled. Please check back later.');
        }

        if ($summary['belowMinimumOrder']) {
            return redirect()->route('store.cart.index')
                ->with('error', 'Minimum order amount of '.$summary['currencySymbol'].number_format($summary['minOrderAmount'], 2).' is required to place an order.');
        }

        $enabledPaymentMethods = $settingsService->enabledPaymentMethods();
        if (empty($enabledPaymentMethods)) {
            return redirect()->route('store.cart.index')
                ->with('error', 'No payment methods are currently available. Please contact support.');
        }

        /** @var User $customer */
        $customer = Auth::guard('web')->user();
        $addresses = $customer->addresses()->orderByDesc('is_default')->latest()->get();

        return view('store.checkout.index', array_merge($summary, [
            'customer' => $customer,
            'addresses' => $addresses,
            'codEnabled' => $settingsService->isCodEnabled(),
            'razorpayEnabled' => $settingsService->isRazorpayEnabled(),
        ]));
    }

    public function store(
        CheckoutRequest $request,
        CartController $cartController,
        CouponService $couponService,
        CartService $cartService,
        OrderService $orderService,
        WebsiteSettingsService $settingsService
    ): RedirectResponse {
        /** @var User $customer */
        $customer = Auth::guard('web')->user();
        $summary = $cartController->buildCartSummary($couponService, $cartService, skipCouponValidation: true);

        if (empty($summary['items'])) {
            return redirect()->route('store.cart.index')
                ->with('error', 'Your cart is empty.');
        }

        if (! $summary['deliveryEnabled']) {
            return redirect()->route('store.cart.index')
                ->with('error', 'Delivery service is currently disabled. Unable to place order.');
        }

        if ($summary['belowMinimumOrder']) {
            return redirect()->route('store.cart.index')
                ->with('error', 'Minimum order amount of '.$summary['currencySymbol'].number_format($summary['minOrderAmount'], 2).' is required to place an order.');
        }

        $validated = $request->validated();

        if (! in_array($validated['payment_method'], $settingsService->enabledPaymentMethods(), true)) {
            return back()
                ->withInput()
                ->with('error', 'Selected payment method is currently disabled.');
        }

        if (! empty($validated['address_id'])) {
            $address = $customer->addresses()->whereKey((int) $validated['address_id'])->firstOrFail();
            $shippingAddress = [
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'address_line_1' => $address->address_line_1,
                'address_line_2' => $address->address_line_2,
                'city' => $address->city,
                'state' => $address->state,
                'postal_code' => $address->postal_code,
            ];
        } else {
            $shippingAddress = [
                'recipient_name' => $validated['recipient_name'],
                'phone' => $validated['phone'],
                'address_line_1' => $validated['address_line_1'],
                'address_line_2' => $validated['address_line_2'] ?? null,
                'city' => $validated['city'],
                'state' => $validated['state'],
                'postal_code' => $validated['postal_code'],
            ];
        }

        $lineItems = array_map(
            fn (array $item) => [
                'product_id' => $item['product']->id,
                'quantity' => $item['quantity'],
            ],
            $summary['items']
        );

        $appliedCouponCode = session('applied_coupon_code');

        try {
            $order = $orderService->placeOrder(
                customer: $customer,
                lineItems: $lineItems,
                shippingAddress: $shippingAddress,
                paymentMethod: $validated['payment_method'],
                discountAmount: 0.0,
                deliveryCharge: (float) $summary['deliveryCharge'],
                couponId: null,
                notes: $validated['notes'] ?? null,
                couponCode: is_string($appliedCouponCode) && $appliedCouponCode !== '' ? $appliedCouponCode : null,
            );

            $cartService->clearCart($customer);

            if ($order->payment_method === 'razorpay') {
                return redirect()->route('store.checkout.razorpay', $order)
                    ->with('success', "Order #{$order->order_number} created! Complete your Razorpay payment below.");
            }

            return redirect()->route('store.checkout.success', $order)
                ->with('success', "Order #{$order->order_number} placed successfully!");
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function razorpay(Order $order, WebsiteSettingsService $settingsService): View|RedirectResponse
    {
        if ($order->user_id !== Auth::guard('web')->id()) {
            abort(403);
        }

        if ($order->payment_method !== 'razorpay') {
            return redirect()->route('store.checkout.success', $order);
        }

        if ($order->payment_status === 'paid') {
            return redirect()->route('store.checkout.success', $order)
                ->with('success', 'This order has already been paid.');
        }

        $order->load(['items', 'payment']);

        return view('store.checkout.razorpay', [
            'order' => $order,
            'razorpayKeyId' => $settingsService->getRazorpayKeyId(),
            'currencySymbol' => (string) $settingsService->get('currency_symbol', '₹'),
        ]);
    }

    public function verifyRazorpay(
        Request $request,
        Order $order,
        PaymentVerificationService $verificationService
    ): RedirectResponse {
        if ($order->user_id !== Auth::guard('web')->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:120'],
            'razorpay_payment_id' => ['required', 'string', 'max:120'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ]);

        try {
            $verificationService->verifyRazorpayPayment(
                $order,
                $validated['razorpay_order_id'],
                $validated['razorpay_payment_id'],
                $validated['razorpay_signature']
            );

            return redirect()->route('store.checkout.success', $order)
                ->with('success', "Payment verified! Order #{$order->order_number} is confirmed.");
        } catch (DomainException $e) {
            return redirect()->route('store.checkout.razorpay', $order)
                ->with('error', $e->getMessage());
        }
    }

    public function success(Order $order, WebsiteSettingsService $settingsService): View
    {
        if ($order->user_id !== Auth::guard('web')->id()) {
            abort(403);
        }

        $order->load(['items', 'coupon', 'payment']);

        return view('store.checkout.success', [
            'order' => $order,
            'currencySymbol' => (string) $settingsService->get('currency_symbol', '₹'),
        ]);
    }
}
