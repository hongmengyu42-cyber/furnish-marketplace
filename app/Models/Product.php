<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    public const COLORS = [
        'Gray',
        'Black',
        'Wood',
        'Beige',
        'White',
    ];

    protected $table = 'products';

    protected $fillable = [
        'category_id',
        'shop_id',
        'name',
        'sku',
        'description',
        'price',
        'compare_at_price',
        'stock',
        'color',
        'material',
        'dimensions',
        'image_url',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'stock' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('id');
    }

    public function activeVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->where('is_active', true)->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    /**
     * Restrict products to warehouse-direct listings or verified active partner studios.
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->whereNull('shop_id')
                ->orWhereHas('shop', fn (Builder $s) => $s->publiclyVisible());
        });
    }

    /**
     * Determine whether this product should be visible to public storefront and API visitors.
     */
    public function isPubliclyVisible(): bool
    {
        if ($this->shop_id === null) {
            return true;
        }

        $shop = $this->relationLoaded('shop') ? $this->shop : $this->shop()->first();

        return $shop !== null && $shop->is_verified && $shop->is_active;
    }

    public function hasActiveVariants(): bool
    {
        return $this->resolvedActiveVariants()->isNotEmpty();
    }

    public function availableStock(): int
    {
        $activeVariants = $this->resolvedActiveVariants();

        if ($activeVariants->isNotEmpty()) {
            return (int) $activeVariants->sum('stock');
        }

        return (int) $this->stock;
    }

    public function isInStock(): bool
    {
        return $this->availableStock() > 0;
    }

    /**
     * @return Collection<int, ProductVariant>
     */
    private function resolvedActiveVariants(): Collection
    {
        if ($this->relationLoaded('activeVariants')) {
            return $this->getRelation('activeVariants');
        }

        if ($this->relationLoaded('variants')) {
            return $this->getRelation('variants')->where('is_active', true)->values();
        }

        return $this->activeVariants()->get();
    }
}
