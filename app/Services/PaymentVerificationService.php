<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Order;
use App\Models\Payment;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaymentVerificationService
{
    /**
     * Verify a Razorpay online payment server-side using HMAC-SHA256 signature verification.
     * Prevents duplicate payment processing and never marks an unverified payment as paid.
     */
    public function verifyRazorpayPayment(
        Order $order,
        string $razorpayOrderId,
        string $razorpayPaymentId,
        string $razorpaySignature
    ): Payment {
        $secret = (string) (config('services.razorpay.key_secret') ?: app(WebsiteSettingsService::class)->getRazorpayKeySecret());

        if ($secret === '') {
            throw new DomainException('Razorpay secret key is not configured on the server.');
        }

        if ($order->payment_method !== 'razorpay') {
            throw new DomainException('Razorpay verification only applies to Razorpay orders.');
        }

        return DB::transaction(function () use ($order, $razorpayOrderId, $razorpayPaymentId, $razorpaySignature, $secret) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->with('payment')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existingPayment = $lockedOrder->payment;
            if ($existingPayment && $existingPayment->status === Payment::STATUS_PAID) {
                throw new DomainException('This payment has already been verified and processed.');
            }

            $duplicateTxn = Payment::query()
                ->where('razorpay_payment_id', $razorpayPaymentId)
                ->where('status', Payment::STATUS_PAID)
                ->where('order_id', '!=', $lockedOrder->id)
                ->exists();

            if ($duplicateTxn) {
                throw new DomainException('Duplicate Razorpay payment ID detected.');
            }

            $expectedSignature = hash_hmac('sha256', $razorpayOrderId.'|'.$razorpayPaymentId, $secret);

            if (! hash_equals($expectedSignature, $razorpaySignature)) {
                $lockedOrder->update(['payment_status' => Payment::STATUS_FAILED]);

                Payment::query()->updateOrCreate(
                    ['order_id' => $lockedOrder->id],
                    [
                        'user_id' => $lockedOrder->user_id,
                        'payment_method' => 'razorpay',
                        'amount' => $lockedOrder->total_amount,
                        'status' => Payment::STATUS_FAILED,
                        'razorpay_order_id' => $razorpayOrderId,
                        'razorpay_payment_id' => $razorpayPaymentId,
                        'gateway_response' => [
                            'event' => 'signature_verification',
                            'signature_verified' => false,
                            'razorpay_order_id' => $razorpayOrderId,
                            'razorpay_payment_id' => $razorpayPaymentId,
                            'checked_at' => now()->toIso8601String(),
                        ],
                    ]
                );

                throw new DomainException('Razorpay payment signature verification failed.');
            }

            $payment = Payment::query()->updateOrCreate(
                ['order_id' => $lockedOrder->id],
                [
                    'user_id' => $lockedOrder->user_id,
                    'transaction_id' => $razorpayPaymentId,
                    'payment_method' => 'razorpay',
                    'amount' => $lockedOrder->total_amount,
                    'status' => Payment::STATUS_PAID,
                    'razorpay_order_id' => $razorpayOrderId,
                    'razorpay_payment_id' => $razorpayPaymentId,
                    'razorpay_signature' => $razorpaySignature,
                    'paid_at' => now(),
                    'gateway_response' => [
                        'event' => 'signature_verification',
                        'signature_verified' => true,
                        'razorpay_order_id' => $razorpayOrderId,
                        'razorpay_payment_id' => $razorpayPaymentId,
                        'verified_at' => now()->toIso8601String(),
                    ],
                ]
            );

            $lockedOrder->update(['payment_status' => Payment::STATUS_PAID]);

            return $payment->fresh(['order', 'user']);
        });
    }

    /**
     * Mark a Cash on Delivery payment as collected by an authorized admin.
     */
    public function collectCodPayment(Payment $payment, Admin $admin): Payment
    {
        return DB::transaction(function () use ($payment, $admin) {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()
                ->with('order')
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->payment_method !== 'cod') {
                throw new DomainException('Online Razorpay payments cannot be manually marked as collected without gateway verification.');
            }

            if ($lockedPayment->status === Payment::STATUS_PAID) {
                throw new DomainException('This COD payment has already been marked as collected.');
            }

            if ($lockedPayment->status === Payment::STATUS_REFUNDED) {
                throw new DomainException('Refunded payments cannot be marked as collected.');
            }

            if ($lockedPayment->order?->order_status === Order::STATUS_CANCELLED) {
                throw new DomainException('Cannot collect COD payment for a cancelled order.');
            }

            $now = now();
            $transactionId = $lockedPayment->transaction_id ?: 'COD-'.($lockedPayment->order?->order_number ?? $lockedPayment->order_id);

            $lockedPayment->update([
                'transaction_id' => $transactionId,
                'status' => Payment::STATUS_PAID,
                'paid_at' => $now,
                'collected_at' => $now,
                'collected_by_admin_id' => $admin->id,
                'gateway_response' => array_merge($lockedPayment->gateway_response ?? [], [
                    'event' => 'cod_collected',
                    'collected_by_admin_id' => $admin->id,
                    'collected_by_admin_name' => $admin->name,
                    'collected_at' => $now->toIso8601String(),
                ]),
            ]);

            $lockedPayment->order?->update(['payment_status' => Payment::STATUS_PAID]);

            return $lockedPayment->fresh(['order', 'user', 'collectedByAdmin']);
        });
    }

    /**
     * Process a refund for an eligible paid transaction.
     * Razorpay refunds require a confirmed 2xx response from the Razorpay Refund API.
     */
    public function processRefund(Payment $payment, Admin $admin, float $refundAmount, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $refundAmount, $reason) {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()
                ->with('order')
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status === Payment::STATUS_REFUNDED) {
                throw new DomainException('This payment has already been refunded.');
            }

            if ($lockedPayment->status !== Payment::STATUS_PAID) {
                throw new DomainException('Only paid transactions are eligible for a refund.');
            }

            if ($refundAmount <= 0 || $refundAmount > (float) $lockedPayment->amount) {
                throw new DomainException('Refund amount must be greater than zero and cannot exceed the paid amount.');
            }

            $refundTxnId = null;
            $gatewayMeta = $lockedPayment->gateway_response ?? [];

            if ($lockedPayment->payment_method === 'razorpay') {
                $settingsService = app(WebsiteSettingsService::class);
                $keyId = (string) (config('services.razorpay.key_id') ?: $settingsService->getRazorpayKeyId());
                $keySecret = (string) (config('services.razorpay.key_secret') ?: $settingsService->getRazorpayKeySecret());
                $rzpPaymentId = (string) ($lockedPayment->razorpay_payment_id ?: $lockedPayment->transaction_id);

                if ($keyId === '' || $keySecret === '') {
                    throw new DomainException('Razorpay API credentials must be configured to process online refunds.');
                }

                if ($rzpPaymentId === '') {
                    throw new DomainException('Missing Razorpay payment ID; cannot submit gateway refund.');
                }

                $response = Http::withBasicAuth($keyId, $keySecret)
                    ->timeout(15)
                    ->post("https://api.razorpay.com/v1/payments/{$rzpPaymentId}/refund", [
                        'amount' => (int) round($refundAmount * 100),
                        'notes' => [
                            'reason' => $reason,
                            'admin_id' => (string) $admin->id,
                        ],
                    ]);

                if (! $response->successful()) {
                    $gatewayError = (string) ($response->json('error.description') ?? 'Razorpay refund request was rejected by the gateway.');
                    throw new DomainException("Razorpay refund failed: {$gatewayError}");
                }

                $refundTxnId = (string) ($response->json('id') ?? '');
                if ($refundTxnId === '') {
                    throw new DomainException('Razorpay did not return a valid refund reference ID.');
                }

                $gatewayMeta['refund'] = [
                    'gateway' => 'razorpay',
                    'refund_id' => $refundTxnId,
                    'status' => $response->json('status') ?? 'processed',
                    'processed_at' => now()->toIso8601String(),
                ];
            } else {
                $refundTxnId = 'REF-COD-'.strtoupper(Str::random(10));
                $gatewayMeta['refund'] = [
                    'gateway' => 'cod',
                    'refund_id' => $refundTxnId,
                    'status' => 'processed',
                    'processed_at' => now()->toIso8601String(),
                ];
            }

            $lockedPayment->update([
                'status' => Payment::STATUS_REFUNDED,
                'refund_transaction_id' => $refundTxnId,
                'refund_amount' => round($refundAmount, 2),
                'refund_reason' => $reason,
                'refunded_by_admin_id' => $admin->id,
                'refunded_at' => now(),
                'gateway_response' => $gatewayMeta,
            ]);

            $lockedPayment->order?->update([
                'payment_status' => Payment::STATUS_REFUNDED,
                'order_status' => Order::STATUS_RETURNED,
            ]);

            return $lockedPayment->fresh(['order', 'user', 'refundedByAdmin']);
        });
    }
}
