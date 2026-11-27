<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Coupon extends Model
{
    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    protected $fillable = [
        'shop_id',
        'code',
        'type',
        'value',
        'min_order_amount',
        'max_uses',
        'used_count',
        'expires_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * Sum line totals in a cart collection eligible for this coupon (all items for global, or studio-matched only).
     *
     * @param  Collection<int, array<string, mixed>>  $items
     */
    public function eligibleSubtotalForItems(Collection $items): float
    {
        if ($this->shop_id === null) {
            return round((float) $items->sum('line_total'), 2);
        }

        return round((float) $items
            ->filter(fn (array $item): bool => $item['product']?->shop_id === $this->shop_id)
            ->sum('line_total'), 2);
    }

    /**
     * Check whether the coupon is valid for a given eligible subtotal.
     */
    public function isValidForSubtotal(float $subtotal): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return false;
        }

        if ($this->min_order_amount !== null && $subtotal < (float) $this->min_order_amount) {
            return false;
        }

        return true;
    }

    /**
     * Compute the dollar discount amount for a given eligible subtotal.
     */
    public function calculateDiscount(float $subtotal): float
    {
        if (! $this->isValidForSubtotal($subtotal) || $subtotal <= 0) {
            return 0.00;
        }

        $discount = $this->type === self::TYPE_PERCENT
            ? $subtotal * ((float) $this->value / 100)
            : (float) $this->value;

        return round(min($subtotal, max(0, $discount)), 2);
    }
}
