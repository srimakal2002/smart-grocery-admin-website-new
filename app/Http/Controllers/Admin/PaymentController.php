<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProcessRefundRequest;
use App\Http\Requests\Admin\VerifyRazorpayPaymentRequest;
use App\Models\Admin;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\PaymentVerificationService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $paymentMethod = (string) $request->query('payment_method', 'all');
        $status = (string) $request->query('status', 'all');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');
        $refundEligible = $request->boolean('refund_eligible');

        $query = Payment::query()
            ->with(['order', 'user', 'collectedByAdmin', 'refundedByAdmin']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('razorpay_payment_id', 'like', "%{$search}%")
                    ->orWhere('refund_transaction_id', 'like', "%{$search}%")
                    ->orWhereHas('order', fn ($oq) => $oq->where('order_number', 'like', "%{$search}%"));
            });
        }

        if (in_array($paymentMethod, ['razorpay', 'cod'], true)) {
            $query->where('payment_method', $paymentMethod);
        }

        if ($refundEligible) {
            $query->where('status', Payment::STATUS_PAID);
        } elseif (in_array($status, Payment::STATUSES, true)) {
            $query->where('status', $status);
        }

        if ($dateFrom !== '' && strtotime($dateFrom) !== false) {
            $from = Carbon::parse($dateFrom)->startOfDay();
            $query->whereRaw('COALESCE(paid_at, created_at) >= ?', [$from]);
        }

        if ($dateTo !== '' && strtotime($dateTo) !== false) {
            $to = Carbon::parse($dateTo)->endOfDay();
            $query->whereRaw('COALESCE(paid_at, created_at) <= ?', [$to]);
        }

        $payments = $query
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'totalCount' => Payment::query()->count(),
            'paidAmount' => (float) Payment::query()->where('status', Payment::STATUS_PAID)->sum('amount'),
            'pendingCount' => Payment::query()->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_PROCESSING])->count(),
            'failedCount' => Payment::query()->where('status', Payment::STATUS_FAILED)->count(),
            'refundedCount' => Payment::query()->where('status', Payment::STATUS_REFUNDED)->count(),
        ];

        return view('admin.payments.index', [
            'payments' => $payments,
            'stats' => $stats,
            'statuses' => Payment::STATUSES,
            'currencySymbol' => (string) Setting::getValue('currency_symbol', '₹'),
            'filters' => [
                'search' => $search,
                'payment_method' => $paymentMethod,
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'refund_eligible' => $refundEligible,
            ],
        ]);
    }

    public function show(Payment $payment): View
    {
        $payment->load(['order.items', 'user', 'collectedByAdmin', 'refundedByAdmin']);

        return view('admin.payments.show', [
            'payment' => $payment,
            'currencySymbol' => (string) Setting::getValue('currency_symbol', '₹'),
        ]);
    }

    public function verifyRazorpay(
        VerifyRazorpayPaymentRequest $request,
        Payment $payment,
        PaymentVerificationService $service
    ): RedirectResponse {
        $validated = $request->validated();

        try {
            $service->verifyRazorpayPayment(
                $payment->order,
                $validated['razorpay_order_id'],
                $validated['razorpay_payment_id'],
                $validated['razorpay_signature']
            );

            return back()->with('success', 'Razorpay payment verified and marked as Paid.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function collectCod(Payment $payment, PaymentVerificationService $service): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        try {
            $service->collectCodPayment($payment, $admin);

            return back()->with('success', 'Cash on Delivery payment marked as collected.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function refund(
        ProcessRefundRequest $request,
        Payment $payment,
        PaymentVerificationService $service
    ): RedirectResponse {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $validated = $request->validated();

        try {
            $updated = $service->processRefund(
                $payment,
                $admin,
                (float) $validated['refund_amount'],
                $validated['refund_reason']
            );

            return back()->with('success', "Refund processed successfully (Ref: {$updated->refund_transaction_id}).");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
