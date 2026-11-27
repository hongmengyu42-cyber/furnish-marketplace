<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'sku',
        'color',
        'size',
        'price_adjustment',
        'stock',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_adjustment' => 'decimal:2',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function label(): string
    {
        $parts = array_values(array_filter([$this->color, $this->size], fn ($v) => filled($v)));

        if (! empty($parts)) {
            return implode(' / ', $parts);
        }

        return $this->sku ?: 'Standard';
    }

    public function isInStock(): bool
    {
        return $this->is_active && $this->stock > 0;
    }

    public function effectivePrice(?Product $product = null): float
    {
        $baseProduct = $product ?? $this->product;
        $basePrice = (float) ($baseProduct?->price ?? 0);

        return max(0.0, round($basePrice + (float) $this->price_adjustment, 2));
    }
}
