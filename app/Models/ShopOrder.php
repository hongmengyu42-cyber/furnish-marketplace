<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShopOrder extends Model
{
    public const PAYOUT_UNPAID = 'unpaid';

    public const PAYOUT_READY = 'ready';

    public const PAYOUT_PAID = 'paid';

    public const PAYOUT_CANCELLED = 'cancelled';

    protected $fillable = [
        'order_id',
        'shop_id',
        'shop_name',
        'shipping_method',
        'shipping_cost',
        'subtotal',
        'discount_amount',
        'platform_fee_rate',
        'platform_fee_amount',
        'net_payout_amount',
        'payout_status',
        'shop_payout_id',
        'pickup_address_snapshot',
        'pickup_hours_snapshot',
        'status',
        'carrier',
        'tracking_number',
        'fulfilled_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'shipping_cost' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'platform_fee_rate' => 'decimal:2',
            'platform_fee_amount' => 'decimal:2',
            'net_payout_amount' => 'decimal:2',
            'fulfilled_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(ShopPayout::class, 'shop_payout_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isPickup(): bool
    {
        return $this->shipping_method === Order::SHIPPING_PICKUP;
    }

    public function shippingMethodLabel(): string
    {
        return match ($this->shipping_method) {
            Order::SHIPPING_EXPRESS => 'Express Delivery',
            Order::SHIPPING_PICKUP => 'Showroom Pickup',
            default => 'Standard Delivery',
        };
    }

    /**
     * Compute commission & net payout figures for a shop sub-order before persistence or payout updates.
     *
     * @return array{platform_fee_rate: float, platform_fee_amount: float, net_payout_amount: float}
     */
    public static function calculateCommissionBreakdown(
        float $subtotal,
        float $discountAmount,
        float $shippingCost,
        float $feeRatePercent,
    ): array {
        $netMerchandise = max(0.0, round($subtotal - $discountAmount, 2));
        $feeRatePercent = max(0.0, min(50.0, round($feeRatePercent, 2)));
        $feeAmount = round($netMerchandise * ($feeRatePercent / 100), 2);
        $netPayout = round($netMerchandise - $feeAmount + $shippingCost, 2);

        return [
            'platform_fee_rate' => $feeRatePercent,
            'platform_fee_amount' => $feeAmount,
            'net_payout_amount' => $netPayout,
        ];
    }

    /**
     * Derive whether this studio sub-order is eligible for merchant payout settlement.
     */
    public static function resolvePayoutStatus(Order $order, string $subOrderStatus, ?string $currentPayoutStatus = null): string
    {
        if ($currentPayoutStatus === self::PAYOUT_PAID) {
            return self::PAYOUT_PAID;
        }

        if (
            $subOrderStatus === Order::STATUS_CANCELLED
            || $order->status === Order::STATUS_CANCELLED
            || in_array($order->payment_status, [Order::PAYMENT_FAILED, Order::PAYMENT_REFUNDED], true)
        ) {
            return self::PAYOUT_CANCELLED;
        }

        if ($order->payment_status === Order::PAYMENT_PAID || $subOrderStatus === Order::STATUS_DELIVERED) {
            return self::PAYOUT_READY;
        }

        return self::PAYOUT_UNPAID;
    }
}
