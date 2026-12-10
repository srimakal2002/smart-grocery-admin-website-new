<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_OUT_FOR_DELIVERY = 'out_for_delivery';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_RETURNED = 'returned';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_PROCESSING,
        self::STATUS_SHIPPED,
        self::STATUS_OUT_FOR_DELIVERY,
        self::STATUS_DELIVERED,
        self::STATUS_RETURNED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'order_number',
        'user_id',
        'coupon_id',
        'subtotal',
        'discount_amount',
        'delivery_charge',
        'total_amount',
        'payment_method',
        'payment_status',
        'order_status',
        'shipping_address_snapshot',
        'notes',
        'ordered_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'shipping_address_snapshot' => 'array',
            'ordered_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->order_status) {
            self::STATUS_DELIVERED => 'bg-success-subtle text-success border border-success-subtle',
            self::STATUS_RETURNED => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
            self::STATUS_CANCELLED => 'bg-danger-subtle text-danger border border-danger-subtle',
            self::STATUS_PENDING => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::STATUS_CONFIRMED, self::STATUS_PROCESSING => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            self::STATUS_SHIPPED, self::STATUS_OUT_FOR_DELIVERY => 'bg-primary-subtle text-primary border border-primary-subtle',
            default => 'bg-secondary-subtle text-secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return ucwords(str_replace('_', ' ', (string) $this->order_status));
    }

    public function getPaymentStatusBadgeClassAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'bg-success-subtle text-success border border-success-subtle',
            'failed' => 'bg-danger-subtle text-danger border border-danger-subtle',
            'refunded' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'processing' => 'bg-primary-subtle text-primary border border-primary-subtle',
            default => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        };
    }

    public function getFormattedShippingAddressAttribute(): string
    {
        $snapshot = is_array($this->shipping_address_snapshot) ? $this->shipping_address_snapshot : [];

        return collect([
            $snapshot['address_line_1'] ?? null,
            $snapshot['address_line_2'] ?? null,
            $snapshot['city'] ?? null,
            $snapshot['state'] ?? null,
            $snapshot['postal_code'] ?? null,
        ])->filter(fn ($part) => filled($part))->implode(', ');
    }

    public function canBeCancelled(): bool
    {
        return ! in_array($this->order_status, [self::STATUS_DELIVERED, self::STATUS_RETURNED, self::STATUS_CANCELLED], true);
    }
}
