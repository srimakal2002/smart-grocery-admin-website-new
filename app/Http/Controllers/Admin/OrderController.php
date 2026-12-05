<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\Setting;
use App\Services\OrderService;
use App\Services\SimplePdfGenerator;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');
        $paymentMethod = (string) $request->query('payment_method', 'all');
        $paymentStatus = (string) $request->query('payment_status', 'all');
        $orderStatus = (string) $request->query('order_status', 'all');

        $query = Order::query()
            ->with(['user', 'payment'])
            ->withCount('items');

        if ($search !== '') {
            $cleanId = ltrim($search, '#');
            $query->where(function ($q) use ($search, $cleanId) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));

                if (is_numeric($cleanId)) {
                    $q->orWhere('id', (int) $cleanId);
                }
            });
        }

        if ($dateFrom !== '' && strtotime($dateFrom) !== false) {
            $query->where('ordered_at', '>=', Carbon::parse($dateFrom)->startOfDay());
        }

        if ($dateTo !== '' && strtotime($dateTo) !== false) {
            $query->where('ordered_at', '<=', Carbon::parse($dateTo)->endOfDay());
        }

        if (in_array($paymentMethod, ['cod', 'razorpay'], true)) {
            $query->where('payment_method', $paymentMethod);
        }

        if (in_array($paymentStatus, ['pending', 'paid', 'failed', 'refunded'], true)) {
            $query->where('payment_status', $paymentStatus);
        }

        if (in_array($orderStatus, Order::STATUSES, true)) {
            $query->where('order_status', $orderStatus);
        }

        $orders = $query
            ->latest('ordered_at')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total' => Order::query()->count(),
            'pending' => Order::query()->where('order_status', Order::STATUS_PENDING)->count(),
            'active' => Order::query()->whereIn('order_status', [
                Order::STATUS_CONFIRMED,
                Order::STATUS_PROCESSING,
                Order::STATUS_SHIPPED,
                Order::STATUS_OUT_FOR_DELIVERY,
            ])->count(),
            'delivered' => Order::query()->where('order_status', Order::STATUS_DELIVERED)->count(),
            'cancelled' => Order::query()->where('order_status', Order::STATUS_CANCELLED)->count(),
        ];

        return view('admin.orders.index', [
            'orders' => $orders,
            'stats' => $stats,
            'statuses' => Order::STATUSES,
            'currencySymbol' => (string) Setting::getValue('currency_symbol', '₹'),
            'filters' => [
                'search' => $search,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'order_status' => $orderStatus,
            ],
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'coupon', 'payment', 'items.product.primaryImage']);

        return view('admin.orders.show', [
            'order' => $order,
            'statuses' => Order::STATUSES,
            'currencySymbol' => (string) Setting::getValue('currency_symbol', '₹'),
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $newStatus = $request->string('order_status')->value();

        try {
            $updated = $orderService->updateStatus($order, $newStatus);

            $message = "Order #{$updated->order_number} status updated to {$updated->status_label}.";
            if ($newStatus === Order::STATUS_CANCELLED) {
                $message .= ' Product stock has been restored.';
            }

            return back()->with('success', $message);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function invoice(Order $order): View
    {
        return view('admin.orders.invoice', $this->buildInvoiceData($order));
    }

    public function downloadInvoice(Order $order, SimplePdfGenerator $pdfFallback): Response
    {
        $data = $this->buildInvoiceData($order);
        $filename = 'invoice-'.$order->order_number.'.pdf';

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.orders.invoice_pdf', $data);

            return $pdf->download($filename);
        }

        $store = $data['store'];
        $currency = $store['currency_symbol'] === '₹' ? 'INR ' : $store['currency_symbol'];
        $lines = [
            $store['name'].' - TAX INVOICE',
            'Email: '.$store['email'].' | Phone: '.$store['phone'],
            'Address: '.$store['address'],
            str_repeat('-', 72),
            'Invoice #: INV-'.$order->order_number.'   Order #: '.$order->order_number,
            'Invoice Date: '.$data['invoiceDate']->format('d M Y, h:i A'),
            'Customer: '.($order->user?->name ?? 'Guest').' ('.($order->user?->email ?? 'N/A').')',
            'Delivery Address: '.($order->formatted_shipping_address ?: 'N/A'),
            'Payment: '.strtoupper((string) $order->payment_method).' ('.ucfirst((string) $order->payment_status).')',
            str_repeat('-', 72),
            'ITEMS:',
        ];

        foreach ($order->items as $item) {
            $lines[] = sprintf(
                '%s (%s) x %d @ %s%.2f = %s%.2f',
                $item->product_name,
                $item->sku,
                $item->quantity,
                $currency,
                (float) $item->unit_price,
                $currency,
                (float) $item->total_price
            );
        }

        $lines[] = str_repeat('-', 72);
        $lines[] = sprintf('Subtotal: %s%.2f', $currency, (float) $order->subtotal);
        $lines[] = sprintf('Discount: -%s%.2f', $currency, (float) $order->discount_amount);
        $lines[] = sprintf('Delivery Charge: %s%.2f', $currency, (float) $order->delivery_charge);
        $lines[] = sprintf('Grand Total: %s%.2f', $currency, (float) $order->total_amount);

        $pdfBytes = $pdfFallback->fromLines($lines);

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function buildInvoiceData(Order $order): array
    {
        $order->load(['user', 'coupon', 'payment', 'items']);
        $settings = app(\App\Services\WebsiteSettingsService::class)->getPublicSettings();

        $storeAddress = collect([
            $settings['store_address'] ?: $settings['address'],
            $settings['store_city'] ?? null,
            $settings['store_state'] ?? null,
            $settings['store_pincode'] ?? null,
        ])->filter(fn ($v) => filled($v))->implode(', ');

        return [
            'order' => $order,
            'invoiceDate' => now(),
            'store' => [
                'name' => (string) ($settings['store_name'] ?: $settings['site_name']),
                'email' => (string) ($settings['store_email'] ?: $settings['contact_email']),
                'phone' => (string) ($settings['store_phone'] ?: $settings['phone_number']),
                'address' => $storeAddress,
                'currency_symbol' => (string) $settings['currency_symbol'],
            ],
        ];
    }
}
