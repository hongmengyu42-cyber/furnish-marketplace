<?php

namespace App\Models;

use Database\Factories\ShopFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shop extends Model
{
    /** @use HasFactory<ShopFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'description',
        'email',
        'phone',
        'address_line',
        'city',
        'state',
        'postal_code',
        'country',
        'latitude',
        'longitude',
        'pickup_enabled',
        'opening_hours',
        'delivery_zones',
        'commission_rate_override',
        'standard_shipping_fee',
        'free_shipping_threshold',
        'express_shipping_fee',
        'interprovince_surcharge',
        'is_verified',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'pickup_enabled' => 'boolean',
            'commission_rate_override' => 'decimal:2',
            'standard_shipping_fee' => 'decimal:2',
            'free_shipping_threshold' => 'decimal:2',
            'express_shipping_fee' => 'decimal:2',
            'interprovince_surcharge' => 'decimal:2',
            'is_verified' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('is_verified', true)->where('is_active', true);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function shopOrders(): HasMany
    {
        return $this->hasMany(ShopOrder::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(ShopPayout::class);
    }

    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }

    public function effectiveCommissionRate(float $platformDefaultRate = 10.00): float
    {
        return $this->commission_rate_override !== null
            ? (float) $this->commission_rate_override
            : $platformDefaultRate;
    }

    public function formattedAddress(): string
    {
        return collect([
            $this->address_line,
            $this->city,
            $this->state,
            $this->postal_code,
            $this->country,
        ])->filter(fn ($v) => filled($v))->implode(', ');
    }

    public function shortLocation(): string
    {
        return collect([$this->city, $this->country])
            ->filter(fn ($v) => filled($v))
            ->implode(', ');
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function directionsUrl(): string
    {
        if ($this->hasCoordinates()) {
            return 'https://www.openstreetmap.org/?mlat='.$this->latitude.'&mlon='.$this->longitude.'#map=15/'.$this->latitude.'/'.$this->longitude;
        }

        return 'https://www.openstreetmap.org/search?query='.rawurlencode($this->formattedAddress());
    }

    /**
     * Compute Haversine great-circle distance in kilometers from the given coordinates.
     */
    public function distanceToKm(float $lat, float $lng): ?float
    {
        if (! $this->hasCoordinates()) {
            return null;
        }

        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($this->latitude - $lat);
        $dLon = deg2rad($this->longitude - $lng);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat)) * cos(deg2rad($this->latitude)) * sin($dLon / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadiusKm * $c, 1);
    }
}
