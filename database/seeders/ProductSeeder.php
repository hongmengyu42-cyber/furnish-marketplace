<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = Category::pluck('id', 'slug');

        $products = [
            [
                'name' => 'Modern Minimalist Chair',
                'sku' => 'FRN-CHR-001',
                'category_id' => $categories['living-room'] ?? null,
                'description' => 'Comfortable ergonomic chair with sturdy wooden legs, suitable for living room or workspace.',
                'price' => 29.00,
                'compare_at_price' => 59.00,
                'stock' => 18,
                'color' => 'Gray',
                'material' => 'Solid Oak & Linen',
                'dimensions' => '62 × 58 × 80 cm',
                'image_url' => '/assets/images/product-img-1.jpg',
                'is_featured' => true,
            ],
            [
                'name' => 'Warm Ambient Floor Lamp',
                'sku' => 'FRN-LMP-002',
                'category_id' => $categories['decor'] ?? null,
                'description' => 'Sleek Scandinavian style floor lamp providing soft, ambient light for any room.',
                'price' => 89.00,
                'compare_at_price' => 95.00,
                'stock' => 12,
                'color' => 'Black',
                'material' => 'Matte Steel & Fabric',
                'dimensions' => '35 × 35 × 155 cm',
                'image_url' => '/assets/images/product-img-2.jpg',
                'is_featured' => true,
            ],
            [
                'name' => 'Royal Comfort Armchair',
                'sku' => 'FRN-ARM-003',
                'category_id' => $categories['living-room'] ?? null,
                'description' => 'Plush upholstered armchair with deep seating and durable fabric finish.',
                'price' => 320.00,
                'compare_at_price' => 380.00,
                'stock' => 6,
                'color' => 'Beige',
                'material' => 'Walnut Frame & Bouclé',
                'dimensions' => '84 × 82 × 78 cm',
                'image_url' => '/assets/images/product-img-3.jpg',
                'is_featured' => true,
            ],
            [
                'name' => 'High Back Boss Chair',
                'sku' => 'FRN-OFF-004',
                'category_id' => $categories['office'] ?? null,
                'description' => 'Executive high back leather chair with lumbar support and swivel base.',
                'price' => 168.00,
                'compare_at_price' => 210.00,
                'stock' => 9,
                'color' => 'Black',
                'material' => 'Vegan Leather & Aluminum',
                'dimensions' => '68 × 70 × 118 cm',
                'image_url' => '/assets/images/product-img-5.jpg',
                'is_featured' => true,
            ],
            [
                'name' => 'Fancy Minimalist Metal Clock',
                'sku' => 'FRN-DEC-005',
                'category_id' => $categories['decor'] ?? null,
                'description' => 'Contemporary geometric wall clock made from brushed brass metal.',
                'price' => 38.00,
                'compare_at_price' => 58.00,
                'stock' => 24,
                'color' => 'Black',
                'material' => 'Brushed Brass & Iron',
                'dimensions' => '40 × 40 × 5 cm',
                'image_url' => '/assets/images/product-img-6.jpg',
                'is_featured' => true,
            ],
            [
                'name' => 'Scandinavian Accent Table',
                'sku' => 'FRN-BED-006',
                'category_id' => $categories['bedroom'] ?? null,
                'description' => 'Compact side table crafted from natural oak with matte protective coating.',
                'price' => 145.00,
                'compare_at_price' => null,
                'stock' => 14,
                'color' => 'Wood',
                'material' => 'Natural European Oak',
                'dimensions' => '50 × 50 × 55 cm',
                'image_url' => '/assets/images/product-img-7.jpg',
                'is_featured' => false,
            ],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(
                ['name' => $product['name']],
                $product
            );
        }

        $chair = Product::where('sku', 'FRN-CHR-001')->first();
        if ($chair) {
            $chairVariants = [
                ['sku' => 'FRN-CHR-001-GRY-STD', 'color' => 'Gray', 'size' => 'Standard', 'price_adjustment' => 0, 'stock' => 10, 'is_active' => true],
                ['sku' => 'FRN-CHR-001-BLK-STD', 'color' => 'Black', 'size' => 'Standard', 'price_adjustment' => 5.00, 'stock' => 8, 'is_active' => true],
                ['sku' => 'FRN-CHR-001-WOD-LRG', 'color' => 'Wood', 'size' => 'Wide', 'price_adjustment' => 12.00, 'stock' => 4, 'is_active' => true],
            ];
            foreach ($chairVariants as $variant) {
                $chair->variants()->updateOrCreate(['sku' => $variant['sku']], $variant);
            }
        }

        $armchair = Product::where('sku', 'FRN-ARM-003')->first();
        if ($armchair) {
            $armchairVariants = [
                ['sku' => 'FRN-ARM-003-BEG-STD', 'color' => 'Beige', 'size' => 'Standard', 'price_adjustment' => 0, 'stock' => 4, 'is_active' => true],
                ['sku' => 'FRN-ARM-003-GRY-LG', 'color' => 'Gray', 'size' => 'Lounge', 'price_adjustment' => 45.00, 'stock' => 2, 'is_active' => true],
            ];
            foreach ($armchairVariants as $variant) {
                $armchair->variants()->updateOrCreate(['sku' => $variant['sku']], $variant);
            }
        }
    }
}
