<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SHIPPED = 'shipped';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PROCESSING,
        self::STATUS_SHIPPED,
        self::STATUS_DELIVERED,
        self::STATUS_CANCELLED,
    ];

    public const PAYMENT_PENDING = 'pending';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_FAILED = 'failed';

    public const PAYMENT_REFUNDED = 'refunded';

    public const PAYMENT_STATUSES = [
        self::PAYMENT_PENDING,
        self::PAYMENT_PAID,
        self::PAYMENT_FAILED,
        self::PAYMENT_REFUNDED,
    ];

    public const SHIPPING_STANDARD = 'standard';

    public const SHIPPING_EXPRESS = 'express';

    public const SHIPPING_PICKUP = 'pickup';

    public const SHIPPING_MIXED = 'mixed';

    public const PAYMENT_METHOD_COD = 'cod';

    public const PAYMENT_METHOD_CARD = 'card';

    protected $fillable = [
        'order_number',
        'user_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'shipping_address',
        'shipping_city',
        'shipping_postal_code',
        'shipping_country',
        'shipping_method',
        'pickup_shop_id',
        'pickup_address_snapshot',
        'payment_method',
        'payment_status',
        'payment_reference',
        'status',
        'subtotal',
        'coupon_code',
        'discount_amount',
        'shipping_cost',
        'tax_amount',
        'total',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public static function generateOrderNumber(): string
    {
        do {
            $number = 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (self::where('order_number', $number)->exists());

        return $number;
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function shopOrders(): HasMany
    {
        return $this->hasMany(ShopOrder::class);
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }

    public function pickupShop(): BelongsTo
    {
        return $this->belongsTo(Shop::class, 'pickup_shop_id');
    }

    public function shippingMethodLabel(): string
    {
        return match ($this->shipping_method) {
            self::SHIPPING_EXPRESS => 'Express Delivery',
            self::SHIPPING_PICKUP => 'Showroom Pickup',
            self::SHIPPING_MIXED => 'Split Per-Studio Fulfillment',
            default => 'Standard Delivery',
        };
    }

    public function hasMultipleShopOrders(): bool
    {
        if ($this->relationLoaded('shopOrders')) {
            return $this->shopOrders->count() > 1;
        }

        return $this->shopOrders()->count() > 1;
    }

    /**
     * Recompute the aggregate parent order status from its per-shop fulfillments.
     */
    public function syncStatusFromShopOrders(): void
    {
        $shopOrders = $this->shopOrders()->get();
        if ($shopOrders->isEmpty()) {
            return;
        }

        $active = $shopOrders->where('status', '!=', self::STATUS_CANCELLED);

        if ($active->isEmpty()) {
            $this->update([
                'status' => self::STATUS_CANCELLED,
                'payment_status' => $this->payment_status === self::PAYMENT_PAID
                    ? self::PAYMENT_REFUNDED
                    : $this->payment_status,
            ]);

            return;
        }

        if ($active->every(fn (ShopOrder $s) => $s->status === self::STATUS_DELIVERED)) {
            $nextStatus = self::STATUS_DELIVERED;
        } elseif ($active->every(fn (ShopOrder $s) => in_array($s->status, [self::STATUS_SHIPPED, self::STATUS_DELIVERED], true))) {
            $nextStatus = self::STATUS_SHIPPED;
        } elseif ($active->contains(fn (ShopOrder $s) => in_array($s->status, [self::STATUS_PROCESSING, self::STATUS_SHIPPED, self::STATUS_DELIVERED], true))) {
            $nextStatus = self::STATUS_PROCESSING;
        } else {
            $nextStatus = self::STATUS_PENDING;
        }

        $this->update(['status' => $nextStatus]);
    }
}
