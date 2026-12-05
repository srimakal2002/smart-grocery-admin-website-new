<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCouponRequest;
use App\Http\Requests\Admin\UpdateCouponRequest;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');
        $type = (string) $request->query('type', 'all');

        $query = Coupon::query()
            ->withCount('usages')
            ->withSum('usages as total_discount_given', 'discount_amount');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (in_array($type, [Coupon::TYPE_PERCENTAGE, Coupon::TYPE_FIXED], true)) {
            $query->where('type', $type);
        }

        $now = now();
        match ($status) {
            'active' => $query->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now)),
            'inactive' => $query->where('is_active', false),
            'scheduled' => $query->where('is_active', true)
                ->whereNotNull('starts_at')
                ->where('starts_at', '>', $now),
            'expired' => $query->whereNotNull('expires_at')
                ->where('expires_at', '<', $now),
            default => null,
        };

        $coupons = $query->latest()->paginate(10)->withQueryString();
        $currencySymbol = (string) Setting::getValue('currency_symbol', '₹');

        $stats = [
            'total' => Coupon::query()->count(),
            'active' => Coupon::query()
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now))
                ->count(),
            'expired' => Coupon::query()
                ->whereNotNull('expires_at')
                ->where('expires_at', '<', $now)
                ->count(),
            'redemptions' => CouponUsage::query()->count(),
        ];

        return view('admin.coupons.index', [
            'coupons' => $coupons,
            'stats' => $stats,
            'currencySymbol' => $currencySymbol,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'type' => $type,
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.coupons.create', [
            'currencySymbol' => (string) Setting::getValue('currency_symbol', '₹'),
        ]);
    }

    public function store(StoreCouponRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            DB::transaction(function () use ($validated) {
                Coupon::query()->create([
                    'code' => $validated['code'],
                    'description' => $validated['description'] ?? null,
                    'type' => $validated['type'],
                    'value' => $validated['value'],
                    'min_order_amount' => $validated['min_order_amount'],
                    'max_discount_amount' => $validated['max_discount_amount'] ?? null,
                    'usage_limit' => $validated['usage_limit'] ?? null,
                    'per_customer_limit' => $validated['per_customer_limit'] ?? null,
                    'used_count' => 0,
                    'starts_at' => $validated['starts_at'] ?? null,
                    'expires_at' => $validated['expires_at'] ?? null,
                    'is_active' => $validated['is_active'],
                ]);
            });

            return redirect()->route('admin.coupons.index')
                ->with('success', "Coupon \"{$validated['code']}\" created successfully.");
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('error', 'Unable to create coupon. Please check your inputs and try again.');
        }
    }

    public function show(Coupon $coupon): View
    {
        $coupon->loadCount('usages')
            ->loadSum('usages as total_discount_given', 'discount_amount');

        $usages = $coupon->usages()
            ->with(['user:id,name,email', 'order:id,order_number,total_amount,order_status'])
            ->latest('used_at')
            ->paginate(10);

        return view('admin.coupons.show', [
            'coupon' => $coupon,
            'usages' => $usages,
            'currencySymbol' => (string) Setting::getValue('currency_symbol', '₹'),
        ]);
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.edit', [
            'coupon' => $coupon,
            'currencySymbol' => (string) Setting::getValue('currency_symbol', '₹'),
        ]);
    }

    public function update(UpdateCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $validated = $request->validated();

        try {
            DB::transaction(function () use ($coupon, $validated) {
                $coupon->update([
                    'code' => $validated['code'],
                    'description' => $validated['description'] ?? null,
                    'type' => $validated['type'],
                    'value' => $validated['value'],
                    'min_order_amount' => $validated['min_order_amount'],
                    'max_discount_amount' => $validated['max_discount_amount'] ?? null,
                    'usage_limit' => $validated['usage_limit'] ?? null,
                    'per_customer_limit' => $validated['per_customer_limit'] ?? null,
                    'starts_at' => $validated['starts_at'] ?? null,
                    'expires_at' => $validated['expires_at'] ?? null,
                    'is_active' => $validated['is_active'],
                ]);
            });

            return redirect()->route('admin.coupons.index')
                ->with('success', "Coupon \"{$validated['code']}\" updated successfully.");
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('error', 'Unable to update coupon. Please try again.');
        }
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        if ($coupon->orders()->exists() || $coupon->usages()->exists()) {
            return redirect()->route('admin.coupons.index')
                ->with('error', "Cannot delete coupon \"{$coupon->code}\" because it has already been redeemed on orders. You can deactivate it instead.");
        }

        try {
            $code = $coupon->code;
            $coupon->delete();

            return redirect()->route('admin.coupons.index')
                ->with('success', "Coupon \"{$code}\" deleted successfully.");
        } catch (Throwable $e) {
            return redirect()->route('admin.coupons.index')
                ->with('error', 'Unable to delete coupon. Please try again.');
        }
    }

    public function toggleStatus(Coupon $coupon): RedirectResponse
    {
        $nextState = ! $coupon->is_active;
        $coupon->update(['is_active' => $nextState]);

        $label = $nextState ? 'activated' : 'deactivated';

        return back()->with('success', "Coupon \"{$coupon->code}\" has been {$label}.");
    }
}
