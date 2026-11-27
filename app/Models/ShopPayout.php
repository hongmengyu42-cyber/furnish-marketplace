<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ShopPayout extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const METHODS = [
        'bank_transfer' => 'Bank Transfer (ABA / ACLEDA)',
        'stripe_connect' => 'Stripe Connect Payout',
        'manual' => 'Manual Treasury Settlement',
    ];

    protected $fillable = [
        'reference_number',
        'shop_id',
        'gross_amount',
        'platform_fee_amount',
        'net_amount',
        'status',
        'payout_method',
        'payout_reference',
        'notes',
        'paid_by',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'decimal:2',
            'platform_fee_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public static function generateReferenceNumber(): string
    {
        do {
            $number = 'PAY-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (self::where('reference_number', $number)->exists());

        return $number;
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function shopOrders(): HasMany
    {
        return $this->hasMany(ShopOrder::class);
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->payout_method] ?? ucfirst(str_replace('_', ' ', $this->payout_method));
    }
}
