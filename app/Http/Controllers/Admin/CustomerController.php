<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateCustomerRequest;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');
        $sort = (string) $request->query('sort', 'latest');

        $query = User::query()
            ->select(['id', 'name', 'email', 'phone', 'is_active', 'created_at'])
            ->withCount('orders')
            ->withSum(['orders as total_spent' => function ($q) {
                $q->where('order_status', '!=', Order::STATUS_CANCELLED)
                    ->where('payment_status', '!=', 'failed');
            }], 'total_amount');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($sort === 'oldest') {
            $query->oldest('created_at');
        } else {
            $query->latest('created_at');
        }

        $customers = $query->paginate(10)->withQueryString();
        $currencySymbol = (string) Setting::getValue('currency_symbol', '₹');

        $stats = [
            'total' => User::query()->count(),
            'active' => User::query()->where('is_active', true)->count(),
            'inactive' => User::query()->where('is_active', false)->count(),
        ];

        return view('admin.customers.index', [
            'customers' => $customers,
            'currencySymbol' => $currencySymbol,
            'stats' => $stats,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'sort' => $sort,
            ],
        ]);
    }

    public function show(User $customer): View
    {
        $customer->load(['addresses' => fn ($q) => $q->orderByDesc('is_default')->latest()]);

        $totalOrders = $customer->orders()->count();
        $totalSpent = (float) $customer->orders()
            ->where('order_status', '!=', Order::STATUS_CANCELLED)
            ->where('payment_status', '!=', 'failed')
            ->sum('total_amount');

        $recentOrders = $customer->orders()
            ->with(['items', 'payment'])
            ->latest('ordered_at')
            ->limit(5)
            ->get();

        return view('admin.customers.show', [
            'customer' => $customer,
            'totalOrders' => $totalOrders,
            'totalSpent' => $totalSpent,
            'recentOrders' => $recentOrders,
            'currencySymbol' => (string) Setting::getValue('currency_symbol', '₹'),
        ]);
    }

    public function edit(User $customer): View
    {
        return view('admin.customers.edit', [
            'customer' => $customer,
        ]);
    }

    public function update(UpdateCustomerRequest $request, User $customer): RedirectResponse
    {
        $validated = $request->validated();

        try {
            DB::transaction(function () use ($customer, $validated) {
                $isActive = (bool) $validated['is_active'];

                $customer->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'is_active' => $isActive,
                ]);

                if (! $isActive && Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $customer->id)->delete();
                }
            });

            return redirect()->route('admin.customers.show', $customer)
                ->with('success', 'Customer information updated successfully.');
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('error', 'Failed to update customer details. Please try again.');
        }
    }

    public function toggleStatus(User $customer): RedirectResponse
    {
        $newStatus = ! $customer->is_active;

        try {
            DB::transaction(function () use ($customer, $newStatus) {
                $customer->update(['is_active' => $newStatus]);

                if (! $newStatus && Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $customer->id)->delete();
                }
            });

            $label = $newStatus ? 'activated' : 'deactivated';

            return back()->with('success', "Customer \"{$customer->name}\" has been {$label}.");
        } catch (Throwable $e) {
            return back()->with('error', 'Unable to update customer account status.');
        }
    }

    public function orders(Request $request, User $customer): View
    {
        $search = trim((string) $request->query('search', ''));
        $orderStatus = (string) $request->query('order_status', 'all');

        $query = $customer->orders()
            ->with(['items', 'payment']);

        if ($search !== '') {
            $query->where('order_number', 'like', "%{$search}%");
        }

        $validStatuses = [
            Order::STATUS_PENDING,
            Order::STATUS_CONFIRMED,
            Order::STATUS_PROCESSING,
            Order::STATUS_SHIPPED,
            Order::STATUS_OUT_FOR_DELIVERY,
            Order::STATUS_DELIVERED,
            Order::STATUS_CANCELLED,
        ];

        if (in_array($orderStatus, $validStatuses, true)) {
            $query->where('order_status', $orderStatus);
        }

        $orders = $query
            ->latest('ordered_at')
            ->paginate(10)
            ->withQueryString();

        $totalSpent = (float) $customer->orders()
            ->where('order_status', '!=', Order::STATUS_CANCELLED)
            ->where('payment_status', '!=', 'failed')
            ->sum('total_amount');

        return view('admin.customers.orders', [
            'customer' => $customer,
            'orders' => $orders,
            'totalSpent' => $totalSpent,
            'validStatuses' => $validStatuses,
            'currencySymbol' => (string) Setting::getValue('currency_symbol', '₹'),
            'filters' => [
                'search' => $search,
                'order_status' => $orderStatus,
            ],
        ]);
    }
}
