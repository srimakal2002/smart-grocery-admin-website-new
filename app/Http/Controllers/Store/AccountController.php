<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreAddressRequest;
use App\Http\Requests\Store\UpdateProfileRequest;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\User;
use App\Services\WebsiteSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function profile(WebsiteSettingsService $settingsService): View
    {
        /** @var User $customer */
        $customer = Auth::guard('web')->user();

        $addresses = $customer->addresses()->orderByDesc('is_default')->latest()->get();
        $recentOrders = $customer->orders()
            ->with(['payment'])
            ->withCount('items')
            ->latest('ordered_at')
            ->limit(5)
            ->get();

        $totalOrders = $customer->orders()->count();
        $totalSpent = (float) $customer->orders()
            ->where('order_status', '!=', Order::STATUS_CANCELLED)
            ->where('payment_status', '!=', 'failed')
            ->sum('total_amount');

        return view('store.account.profile', [
            'customer' => $customer,
            'addresses' => $addresses,
            'recentOrders' => $recentOrders,
            'totalOrders' => $totalOrders,
            'totalSpent' => $totalSpent,
            'currencySymbol' => (string) $settingsService->get('currency_symbol', '₹'),
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $customer */
        $customer = Auth::guard('web')->user();
        $validated = $request->validated();

        if (! empty($validated['password'])) {
            if (! Hash::check((string) ($validated['current_password'] ?? ''), (string) $customer->password)) {
                return back()
                    ->withErrors(['current_password' => 'Your current password does not match.'])
                    ->with('error', 'Current password is incorrect.');
            }
        }

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $customer->update($updateData);

        return redirect()->route('store.account.profile')
            ->with('success', 'Your profile has been updated.');
    }

    public function storeAddress(StoreAddressRequest $request): RedirectResponse
    {
        /** @var User $customer */
        $customer = Auth::guard('web')->user();
        $validated = $request->validated();
        $isDefault = (bool) ($validated['is_default'] ?? false);

        DB::transaction(function () use ($customer, $validated, $isDefault): void {
            if ($isDefault || $customer->addresses()->count() === 0) {
                $customer->addresses()->update(['is_default' => false]);
                $isDefault = true;
            }

            $customer->addresses()->create([
                'label' => $validated['label'],
                'recipient_name' => $validated['recipient_name'],
                'phone' => $validated['phone'],
                'address_line_1' => $validated['address_line_1'],
                'address_line_2' => $validated['address_line_2'] ?? null,
                'city' => $validated['city'],
                'state' => $validated['state'],
                'postal_code' => $validated['postal_code'],
                'is_default' => $isDefault,
            ]);
        });

        return redirect()->route('store.account.profile')
            ->with('success', 'Delivery address saved.');
    }

    public function destroyAddress(CustomerAddress $address): RedirectResponse
    {
        if ($address->user_id !== Auth::guard('web')->id()) {
            abort(403);
        }

        $address->delete();

        return redirect()->route('store.account.profile')
            ->with('success', 'Address removed.');
    }

    public function orders(Request $request, WebsiteSettingsService $settingsService): View
    {
        /** @var User $customer */
        $customer = Auth::guard('web')->user();
        $status = (string) $request->query('status', 'all');

        $query = $customer->orders()
            ->with(['items.product.primaryImage', 'payment', 'coupon'])
            ->withCount('items');

        if (in_array($status, Order::STATUSES, true)) {
            $query->where('order_status', $status);
        }

        $orders = $query->latest('ordered_at')->paginate(10)->withQueryString();

        return view('store.account.orders', [
            'orders' => $orders,
            'statuses' => Order::STATUSES,
            'activeStatus' => $status,
            'currencySymbol' => (string) $settingsService->get('currency_symbol', '₹'),
        ]);
    }

    public function showOrder(Order $order, WebsiteSettingsService $settingsService): View
    {
        if ($order->user_id !== Auth::guard('web')->id()) {
            abort(403);
        }

        $order->load(['items.product.primaryImage', 'payment', 'coupon']);

        return view('store.account.order_show', [
            'order' => $order,
            'currencySymbol' => (string) $settingsService->get('currency_symbol', '₹'),
        ]);
    }
}
