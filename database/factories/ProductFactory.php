<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'sku' => 'FRN-'.strtoupper(Str::random(6)),
            'description' => fake()->sentence(12),
            'price' => fake()->randomFloat(2, 15, 500),
            'compare_at_price' => null,
            'stock' => 10,
            'color' => fake()->randomElement(Product::COLORS),
            'material' => 'Solid Oak',
            'dimensions' => '70 × 70 × 80 cm',
            'image_url' => '/assets/images/product-img-1.jpg',
            'is_featured' => false,
        ];
    }
}
