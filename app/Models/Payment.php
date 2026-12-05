<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REFUNDED = 'refunded';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PROCESSING,
        self::STATUS_PAID,
        self::STATUS_FAILED,
        self::STATUS_REFUNDED,
    ];

    protected $fillable = [
        'order_id',
        'user_id',
        'transaction_id',
        'payment_method',
        'amount',
        'status',
        'razorpay_order_id',
        'razorpay_payment_id',
        'razorpay_signature',
        'paid_at',
        'collected_by_admin_id',
        'collected_at',
        'refund_transaction_id',
        'refund_amount',
        'refund_reason',
        'refunded_by_admin_id',
        'refunded_at',
        'gateway_response',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'refund_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'collected_at' => 'datetime',
            'refunded_at' => 'datetime',
            'gateway_response' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function collectedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'collected_by_admin_id');
    }

    public function refundedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'refunded_by_admin_id');
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => 'bg-success-subtle text-success border border-success-subtle',
            self::STATUS_FAILED => 'bg-danger-subtle text-danger border border-danger-subtle',
            self::STATUS_REFUNDED => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            self::STATUS_PROCESSING => 'bg-primary-subtle text-primary border border-primary-subtle',
            default => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        };
    }

    public function canCollectCod(): bool
    {
        return $this->payment_method === 'cod'
            && in_array($this->status, [self::STATUS_PENDING, self::STATUS_PROCESSING], true)
            && $this->order?->order_status !== Order::STATUS_CANCELLED;
    }

    public function canBeRefunded(): bool
    {
        return $this->status === self::STATUS_PAID;
    }
}
