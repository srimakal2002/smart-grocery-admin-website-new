<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $currencySymbol = (string) Setting::getValue('currency_symbol', '₹');
        $siteName = (string) Setting::getValue('site_name', 'FreshMart Smart Grocery');

        // Summary KPI metrics
        $totalSales = (float) Order::query()
            ->where('order_status', '!=', Order::STATUS_CANCELLED)
            ->where('payment_status', '!=', 'failed')
            ->sum('total_amount');

        $totalOrders = Order::query()->count();
        $totalProducts = Product::query()->count();
        $totalCustomers = User::query()->count();
        $pendingOrders = Order::query()->where('order_status', Order::STATUS_PENDING)->count();
        $lowStockProductsCount = Product::query()->lowStock()->count();

        // 1. Monthly Revenue (Last 12 Months)
        $startMonth = Carbon::now()->subMonths(11)->startOfMonth();
        $monthExpr = DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', ordered_at)"
            : "DATE_FORMAT(ordered_at, '%Y-%m')";
        $monthlyRaw = Order::query()
            ->selectRaw("{$monthExpr} as ym, COALESCE(SUM(total_amount), 0) as revenue")
            ->where('ordered_at', '>=', $startMonth)
            ->where('order_status', '!=', Order::STATUS_CANCELLED)
            ->where('payment_status', '!=', 'failed')
            ->groupBy('ym')
            ->pluck('revenue', 'ym');

        $monthlyLabels = [];
        $monthlyRevenue = [];
        foreach (CarbonPeriod::create($startMonth, '1 month', Carbon::now()->startOfMonth()) as $month) {
            $ym = $month->format('Y-m');
            $monthlyLabels[] = $month->format('M Y');
            $monthlyRevenue[] = round((float) ($monthlyRaw[$ym] ?? 0), 2);
        }

        // 2. Daily Orders (Last 14 Days)
        $startDay = Carbon::now()->subDays(13)->startOfDay();
        $dailyRaw = Order::query()
            ->selectRaw('DATE(ordered_at) as order_date, COUNT(*) as total_orders')
            ->where('ordered_at', '>=', $startDay)
            ->groupBy('order_date')
            ->pluck('total_orders', 'order_date');

        $dailyLabels = [];
        $dailyOrders = [];
        foreach (CarbonPeriod::create($startDay, '1 day', Carbon::now()->startOfDay()) as $day) {
            $dateKey = $day->format('Y-m-d');
            $dailyLabels[] = $day->format('d M');
            $dailyOrders[] = (int) ($dailyRaw[$dateKey] ?? 0);
        }

        // 3. Best-selling Products (Top 6 by units sold)
        $bestSellingRows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.order_status', '!=', Order::STATUS_CANCELLED)
            ->select('order_items.product_name', DB::raw('SUM(order_items.quantity) as total_qty'))
            ->groupBy('order_items.product_name')
            ->orderByDesc('total_qty')
            ->limit(6)
            ->get();

        $bestSellingLabels = $bestSellingRows->pluck('product_name')->all();
        $bestSellingData = $bestSellingRows->pluck('total_qty')->map(fn ($v) => (int) $v)->all();

        // 4. Category-wise Sales
        $categorySalesRows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->where('orders.order_status', '!=', Order::STATUS_CANCELLED)
            ->select('categories.name as category_name', DB::raw('COALESCE(SUM(order_items.total_price), 0) as total_sales'))
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total_sales')
            ->limit(6)
            ->get();

        $categorySalesLabels = $categorySalesRows->pluck('category_name')->all();
        $categorySalesData = $categorySalesRows->pluck('total_sales')->map(fn ($v) => round((float) $v, 2))->all();

        // Recent Orders Table
        $recentOrders = Order::query()
            ->with(['user', 'payment', 'items'])
            ->latest('ordered_at')
            ->limit(8)
            ->get();

        // Low Stock Alert List
        $lowStockItems = Product::query()
            ->with('category')
            ->lowStock()
            ->orderBy('stock_quantity')
            ->limit(5)
            ->get();

        return view('admin.dashboard.index', [
            'siteName' => $siteName,
            'currencySymbol' => $currencySymbol,
            'metrics' => [
                'totalSales' => $totalSales,
                'totalOrders' => $totalOrders,
                'totalProducts' => $totalProducts,
                'totalCustomers' => $totalCustomers,
                'pendingOrders' => $pendingOrders,
                'lowStockProducts' => $lowStockProductsCount,
            ],
            'charts' => [
                'monthlyRevenue' => [
                    'labels' => $monthlyLabels,
                    'data' => $monthlyRevenue,
                ],
                'dailyOrders' => [
                    'labels' => $dailyLabels,
                    'data' => $dailyOrders,
                ],
                'bestSellingProducts' => [
                    'labels' => $bestSellingLabels,
                    'data' => $bestSellingData,
                ],
                'categorySales' => [
                    'labels' => $categorySalesLabels,
                    'data' => $categorySalesData,
                ],
            ],
            'recentOrders' => $recentOrders,
            'lowStockItems' => $lowStockItems,
        ]);
    }
}
