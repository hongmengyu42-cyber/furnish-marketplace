<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductVariantsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_product_with_variants(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('products.store'), [
                'name' => 'Modular Desk',
                'description' => 'Oak and steel desk.',
                'price' => 200.00,
                'stock' => 0,
                'variants_submitted' => '1',
                'variants' => [
                    [
                        'sku' => 'DESK-BLK-SM',
                        'color' => 'Black',
                        'size' => '120cm',
                        'price_adjustment' => 0,
                        'stock' => 4,
                        'is_active' => '1',
                    ],
                    [
                        'sku' => 'DESK-OAK-LG',
                        'color' => 'Wood',
                        'size' => '160cm',
                        'price_adjustment' => 50,
                        'stock' => 2,
                        'is_active' => '1',
                    ],
                ],
            ])
            ->assertRedirect(route('products.index'));

        $product = Product::where('name', 'Modular Desk')->with('variants')->firstOrFail();
        $this->assertCount(2, $product->variants);
        $this->assertTrue($product->isInStock());
        $this->assertSame(6, $product->availableStock());

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Black / 120cm')
            ->assertSee('Wood / 160cm');

        $this->getJson('/api/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('data.stock', 6)
            ->assertJsonCount(2, 'data.variants');
    }

    public function test_multiple_variants_cart_merge_checkout_and_cancel_inventory_restore(): void
    {
        $customer = User::factory()->create(['password' => 'password123']);
        $product = Product::factory()->create(['name' => 'Lounge Chair', 'price' => 100.00, 'stock' => 0]);
        $gray = $product->variants()->create(['sku' => 'CHR-GRY', 'color' => 'Gray', 'size' => 'Standard', 'price_adjustment' => 0, 'stock' => 3, 'is_active' => true]);
        $wood = $product->variants()->create(['sku' => 'CHR-WOD', 'color' => 'Wood', 'size' => 'Wide', 'price_adjustment' => 25, 'stock' => 2, 'is_active' => true]);

        // Requiring variant selection when variants exist
        $this->post(route('cart.add', $product), ['quantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('error');

        // Guest adds both variants independently + oversell check per variant
        $this->post(route('cart.add', $product), ['variant_id' => $gray->id, 'quantity' => 2])->assertRedirect();
        $this->post(route('cart.add', $product), ['variant_id' => $wood->id, 'quantity' => 1])->assertRedirect();
        $this->post(route('cart.add', $product), ['variant_id' => $wood->id, 'quantity' => 5])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Gray / Standard')
            ->assertSee('Wood / Wide')
            ->assertSee('$325.00'); // 2*100 + 1*125

        // Login merges both distinct variants into cart_items without unique collision
        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'password123',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('cart_items', ['user_id' => $customer->id, 'product_id' => $product->id, 'variant_id' => $gray->id, 'quantity' => 2]);
        $this->assertDatabaseHas('cart_items', ['user_id' => $customer->id, 'product_id' => $product->id, 'variant_id' => $wood->id, 'quantity' => 1]);

        // Checkout decrements per-variant stock cleanly
        $this->actingAs($customer)->post(route('checkout.store'), [
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '555-8888',
            'shipping_address' => '15 Oak Ln',
            'shipping_city' => 'Austin',
            'shipping_postal_code' => '78701',
            'shipping_country' => 'US',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_COD,
        ])->assertRedirect();

        $this->assertSame(1, $gray->fresh()->stock);
        $this->assertSame(1, $wood->fresh()->stock);

        $order = Order::where('user_id', $customer->id)->with('items')->firstOrFail();
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'variant_id' => $gray->id, 'variant_label' => 'Gray / Standard']);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'variant_id' => $wood->id, 'variant_label' => 'Wood / Wide']);

        // Cancel order restores per-variant stock
        $this->actingAs($customer)->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(3, $gray->fresh()->stock);
        $this->assertSame(2, $wood->fresh()->stock);
    }
}
