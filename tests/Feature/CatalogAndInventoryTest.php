<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogAndInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_displays_dynamic_featured_products_and_categories(): void
    {
        $living = Category::create(['name' => 'Living Room', 'slug' => 'living-room']);
        $featured = Product::factory()->create([
            'category_id' => $living->id,
            'name' => 'Featured Lounge Sofa',
            'price' => 250.00,
            'compare_at_price' => 320.00,
            'is_featured' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Featured Lounge Sofa')
            ->assertSee('Living Room (1)')
            ->assertSee('$320.00')
            ->assertSee('$250.00');
    }

    public function test_catalog_supports_search_category_price_color_stock_and_sorting(): void
    {
        $office = Category::create(['name' => 'Office', 'slug' => 'office']);
        $decor = Category::create(['name' => 'Decor', 'slug' => 'decor']);

        Product::factory()->create([
            'category_id' => $office->id,
            'name' => 'Executive Walnut Desk',
            'price' => 280.00,
            'color' => 'Wood',
            'stock' => 5,
        ]);

        Product::factory()->create([
            'category_id' => $decor->id,
            'name' => 'Brass Desk Lamp',
            'price' => 60.00,
            'color' => 'Black',
            'stock' => 0,
        ]);

        $this->get(route('products.index', [
            'category' => 'office',
            'price' => ['100_300'],
            'color' => ['Wood'],
            'in_stock' => '1',
            'search' => 'Walnut',
        ]))
            ->assertOk()
            ->assertSee('Executive Walnut Desk')
            ->assertDontSee('Brass Desk Lamp');

        $this->get(route('products.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Brass Desk Lamp', 'Executive Walnut Desk']);
    }

    public function test_admin_can_manage_product_attributes_and_gallery_images(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $category = Category::create(['name' => 'Bedroom', 'slug' => 'bedroom']);

        $this->actingAs($admin)->post(route('products.store'), [
            'category_id' => $category->id,
            'name' => 'Oak Platform Bed',
            'sku' => 'FRN-BED-999',
            'description' => 'Solid oak platform bed frame.',
            'price' => 450.00,
            'compare_at_price' => 520.00,
            'stock' => 4,
            'color' => 'Wood',
            'material' => 'Solid Oak',
            'dimensions' => '210 × 160 × 90 cm',
            'is_featured' => '1',
            'gallery_files' => [
                UploadedFile::fake()->image('bed-1.jpg'),
                UploadedFile::fake()->image('bed-2.jpg'),
            ],
        ])->assertRedirect(route('products.index'));

        $product = Product::where('sku', 'FRN-BED-999')->firstOrFail();
        $this->assertSame(2, $product->images()->count());
        $this->assertTrue($product->is_featured);

        $imageToRemove = $product->images()->first();

        $this->actingAs($admin)->put(route('products.update', $product), [
            'category_id' => $category->id,
            'name' => 'Oak Platform Bed Updated',
            'sku' => 'FRN-BED-999',
            'description' => 'Updated description.',
            'price' => 440.00,
            'stock' => 7,
            'color' => 'Wood',
            'remove_gallery_ids' => [$imageToRemove->id],
        ])->assertRedirect(route('products.show', $product));

        $this->assertSame(1, $product->images()->count());
        $this->assertSame(7, $product->fresh()->stock);
    }

    public function test_inventory_prevents_overselling_and_decrements_stock_on_checkout(): void
    {
        $product = Product::factory()->create(['name' => 'Limited Bench', 'price' => 120.00, 'stock' => 2]);
        $soldOut = Product::factory()->create(['name' => 'Sold Out Stool', 'price' => 40.00, 'stock' => 0]);

        $this->post(route('cart.add', $soldOut))
            ->assertSessionHas('error');

        $this->post(route('cart.add', $product), ['quantity' => 3])
            ->assertSessionHas('error');

        $this->post(route('cart.add', $product), ['quantity' => 2])
            ->assertSessionHas('success');

        $this->post(route('checkout.store'), [
            'customer_name' => 'Stock Tester',
            'customer_email' => 'stock@example.com',
            'customer_phone' => '555-7777',
            'shipping_address' => '50 Pine St',
            'shipping_city' => 'Seattle',
            'shipping_postal_code' => '98101',
            'shipping_country' => 'United States',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_COD,
        ])->assertRedirect();

        $this->assertSame(0, $product->fresh()->stock);
    }
}
