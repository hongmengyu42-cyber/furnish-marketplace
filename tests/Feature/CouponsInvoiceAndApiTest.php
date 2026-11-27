<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponsInvoiceAndApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_coupon_discount_is_applied_at_cart_and_checkout(): void
    {
        $coupon = Coupon::create([
            'code' => 'WELCOME10',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10.00,
            'max_uses' => 5,
            'is_active' => true,
        ]);

        $product = Product::factory()->create(['price' => 200.00, 'stock' => 5]);
        $this->post(route('cart.add', $product), ['quantity' => 1]);

        $this->post(route('cart.coupon.apply'), ['coupon_code' => 'welcome10'])
            ->assertRedirect(route('cart.index'));

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('WELCOME10')
            ->assertSee('-$20.00');

        $this->post(route('checkout.store'), [
            'customer_name' => 'Promo Buyer',
            'customer_email' => 'promo@example.com',
            'customer_phone' => '555-3333',
            'shipping_address' => '10 Promo Rd',
            'shipping_city' => 'Austin',
            'shipping_postal_code' => '78701',
            'shipping_country' => 'US',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_COD,
        ])->assertRedirect();

        $order = Order::where('customer_email', 'promo@example.com')->firstOrFail();
        $this->assertSame('WELCOME10', $order->coupon_code);
        $this->assertSame('20.00', $order->discount_amount);
        $this->assertSame('14.40', $order->tax_amount); // 8% of ($200 - $20)
        $this->assertSame('194.40', $order->total);
        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_customer_can_cancel_pending_order_restoring_stock_and_view_invoice(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create(['price' => 100.00, 'stock' => 4]);

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 2]);
        $this->actingAs($customer)->post(route('checkout.store'), [
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '555-4444',
            'shipping_address' => '22 Main St',
            'shipping_city' => 'Austin',
            'shipping_postal_code' => '78701',
            'shipping_country' => 'US',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_CARD,
        ])->assertRedirect();

        $order = Order::where('user_id', $customer->id)->firstOrFail();
        $this->assertSame(2, $product->fresh()->stock);

        $this->actingAs($customer)->get(route('orders.invoice', $order))
            ->assertOk()
            ->assertSee($order->order_number);

        // Card demo order started as 'processing', so simulate pending order for customer cancel test
        $order->update(['status' => Order::STATUS_PENDING]);

        $this->actingAs($customer)->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
        $this->assertSame(Order::PAYMENT_REFUNDED, $order->payment_status);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_rest_api_sitemap_and_legal_pages(): void
    {
        $category = Category::create(['name' => 'Decor', 'slug' => 'decor']);
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => 'Brass Lamp']);

        $this->getJson('/api/health')->assertOk()->assertJsonPath('status', 'ok');
        $this->getJson('/api/categories')->assertOk()->assertJsonFragment(['slug' => 'decor']);
        $this->getJson('/api/products')->assertOk()->assertJsonFragment(['name' => 'Brass Lamp']);
        $this->getJson('/api/products/'.$product->id)->assertOk()->assertJsonPath('data.name', 'Brass Lamp');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('products.show', $product), false);

        $this->get('/privacy-policy')->assertOk();
        $this->get('/terms-of-service')->assertOk();
    }
}
