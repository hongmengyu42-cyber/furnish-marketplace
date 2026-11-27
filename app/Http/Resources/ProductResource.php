<?php

namespace App\Http\Resources;

use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'price' => (float) $this->price,
            'compare_at_price' => $this->compare_at_price !== null ? (float) $this->compare_at_price : null,
            'stock' => $this->availableStock(),
            'in_stock' => $this->isInStock(),
            'color' => $this->color,
            'material' => $this->material,
            'dimensions' => $this->dimensions,
            'is_featured' => $this->is_featured,
            'image_url' => $this->image_url,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'gallery' => $this->whenLoaded('images', fn () => $this->images->pluck('image_url')->values()),
            'variants' => $this->whenLoaded('activeVariants', fn () => $this->activeVariants->map(
                fn (ProductVariant $variant): array => [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'color' => $variant->color,
                    'size' => $variant->size,
                    'label' => $variant->label(),
                    'price_adjustment' => (float) $variant->price_adjustment,
                    'price' => $variant->effectivePrice($this->resource),
                    'stock' => $variant->stock,
                    'in_stock' => $variant->isInStock(),
                ]
            )->values()),
            'rating_avg' => $this->reviews_avg_rating !== null ? round((float) $this->reviews_avg_rating, 1) : null,
            'reviews_count' => $this->whenCounted('reviews'),
            'url' => route('products.show', $this->resource),
        ];
    }
}
