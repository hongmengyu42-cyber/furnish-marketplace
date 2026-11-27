<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiShopLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_or_suspended_shop_products_are_hidden_until_admin_verifies(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->shopOwner()->create();

        // Owner sets up shop location -> defaults to pending verification
        $this->actingAs($owner)->patch(route('shop.profile.update'), [
            'name' => 'Siem Reap Joinery Studio',
            'address_line' => '18 Wat Bo Road',
            'city' => 'Siem Reap',
            'country' => 'Cambodia',
            'latitude' => 13.3633,
            'longitude' => 103.8564,
            'pickup_enabled' => '1',
        ])->assertRedirect(route('shop.profile.edit'));

        $shop = Shop::where('user_id', $owner->id)->firstOrFail();
        $this->assertFalse($shop->is_verified);

        $product = Product::factory()->create([
            'shop_id' => $shop->id,
            'name' => 'Koki Wood Low Bench',
        ]);

        // Owner can preview their own unverified shop, while public guests cannot discover it
        $this->actingAs($owner)->get(route('shops.show', $shop))->assertOk();
        $this->post('/logout');
        $this->assertGuest();

        // Hidden on public showroom directory, individual page, and catalog filter while unverified
        $this->get(route('shops.index'))->assertOk()->assertDontSee('Siem Reap Joinery Studio');
        $this->get(route('shops.show', $shop))->assertNotFound();
        $this->get(route('products.index'))->assertOk()->assertDontSee('Koki Wood Low Bench');

        // Shop Owner cannot verify their own shop
        $this->actingAs($owner)->patch(route('admin.shops.verify', $shop))->assertForbidden();

        // Admin verifies the partner shop -> immediately visible everywhere
        $this->actingAs($admin)->patch(route('admin.shops.verify', $shop))->assertRedirect();
        $this->assertTrue($shop->fresh()->is_verified);

        $this->get(route('shops.index'))->assertOk()->assertSee('Siem Reap Joinery Studio');
        $this->get(route('shops.show', $shop))->assertOk()->assertSee('Koki Wood Low Bench');
        $this->get(route('products.index', ['city' => 'Siem Reap']))->assertOk()->assertSee('Koki Wood Low Bench');
    }

    public function test_shop_owners_are_strictly_isolated_to_their_own_catalog_and_orders(): void
    {
        $shopA = Shop::factory()->create(['name' => 'Phnom Penh Craft', 'city' => 'Phnom Penh']);
        $shopB = Shop::factory()->create(['name' => 'Kampong Cham Workshop', 'city' => 'Kampong Cham']);

        $productA = Product::factory()->create(['shop_id' => $shopA->id, 'name' => 'Phnom Penh Teak Table', 'stock' => 5]);
        $productB = Product::factory()->create(['shop_id' => $shopB->id, 'name' => 'Kampong Cham Cedar Chair', 'stock' => 5]);

        $orderA = Order::create([
            'order_number' => 'ORD-SHOP-A',
            'user_id' => User::factory()->create()->id,
            'customer_name' => 'Buyer A',
            'customer_email' => 'buyera@example.com',
            'customer_phone' => '555-1111',
            'shipping_address' => '142 Street 51',
            'shipping_city' => 'Phnom Penh',
            'shipping_postal_code' => '120102',
            'shipping_country' => 'Cambodia',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_COD,
            'payment_status' => Order::PAYMENT_PENDING,
            'status' => Order::STATUS_PENDING,
            'subtotal' => 200,
            'shipping_cost' => 0,
            'tax_amount' => 16,
            'total' => 216,
        ]);
        $orderA->items()->create([
            'product_id' => $productA->id,
            'shop_id' => $shopA->id,
            'product_name' => $productA->name,
            'shop_name' => $shopA->name,
            'unit_price' => 200,
            'quantity' => 1,
            'line_total' => 200,
        ]);

        // Shop Owner B sees only Shop B catalog and cannot touch Shop A products or orders
        $this->actingAs($shopB->owner)->get(route('shop.products.index'))
            ->assertOk()
            ->assertSee('Kampong Cham Cedar Chair')
            ->assertDontSee('Phnom Penh Teak Table');

        $this->actingAs($shopB->owner)->get(route('products.edit', $productA))->assertForbidden();
        $this->actingAs($shopB->owner)->get(route('shop.orders.index'))
            ->assertOk()
            ->assertDontSee('ORD-SHOP-A');
        $this->actingAs($shopB->owner)->get(route('shop.orders.show', $orderA))->assertForbidden();

        // Shop Owner A CAN manage Shop A orders and products
        $this->actingAs($shopA->owner)->get(route('shop.orders.index'))
            ->assertOk()
            ->assertSee('ORD-SHOP-A');
        $this->actingAs($shopA->owner)->get(route('shop.orders.show', $orderA))->assertOk();
    }

    public function test_showrooms_proximity_sorting_and_checkout_pickup_location_snapshot(): void
    {
        $nearShop = Shop::factory()->create([
            'name' => 'Near Phnom Penh Studio',
            'city' => 'Phnom Penh',
            'address_line' => '142 Street 51',
            'latitude' => 11.5529,
            'longitude' => 104.9255,
            'pickup_enabled' => true,
        ]);
        $farShop = Shop::factory()->create([
            'name' => 'Far Siem Reap Studio',
            'city' => 'Siem Reap',
            'latitude' => 13.3633,
            'longitude' => 103.8564,
            'pickup_enabled' => false,
        ]);

        // Distance sorting from Phnom Penh coordinates puts Near Phnom Penh Studio before Far Siem Reap Studio
        $response = $this->get(route('shops.index', ['lat' => '11.5564', 'lng' => '104.9282']));
        $response->assertOk()->assertSeeInOrder(['Near Phnom Penh Studio', 'Far Siem Reap Studio']);

        // Pickup checkout snapshots showroom address & shop name cleanly (street delivery fields optional for pickup-only).
        $product = Product::factory()->create(['shop_id' => $nearShop->id, 'price' => 150, 'stock' => 4]);
        $customer = User::factory()->create();

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 1]);
        $this->actingAs($customer)->post(route('checkout.store'), [
            'customer_name' => 'Pickup Buyer',
            'customer_email' => 'pickup@example.com',
            'customer_phone' => '555-3030',
            'shipping_method' => Order::SHIPPING_PICKUP,
            'pickup_shop_id' => $nearShop->id,
            'payment_method' => Order::PAYMENT_METHOD_COD,
        ])->assertRedirect();

        $order = Order::where('customer_email', 'pickup@example.com')->firstOrFail();
        $this->assertSame($nearShop->id, $order->pickup_shop_id);
        $this->assertStringContainsString('Near Phnom Penh Studio', (string) $order->pickup_address_snapshot);
        $this->assertStringContainsString('142 Street 51', (string) $order->pickup_address_snapshot);

        $this->actingAs($customer)->get(route('orders.invoice', $order))
            ->assertOk()
            ->assertSee('Near Phnom Penh Studio')
            ->assertSee('142 Street 51');
    }

    public function test_mixed_shop_checkout_enforces_pickup_rules_isolates_fulfillment_and_recovers_expired_stripe_stock(): void
    {
        $pickupShop = Shop::factory()->create([
            'name' => 'Phnom Penh Atelier',
            'city' => 'Phnom Penh',
            'address_line' => 'No. 142 Street 51',
            'pickup_enabled' => true,
            'opening_hours' => 'Mon-Sat, 9:00 AM - 7:00 PM',
        ]);
        $deliveryOnlyShop = Shop::factory()->create([
            'name' => 'Siem Reap Workshop',
            'city' => 'Siem Reap',
            'pickup_enabled' => false,
        ]);

        $sofa = Product::factory()->create(['shop_id' => $pickupShop->id, 'name' => 'Phnom Penh Sofa', 'price' => 200.00, 'stock' => 5]);
        $lamp = Product::factory()->create(['shop_id' => $deliveryOnlyShop->id, 'name' => 'Siem Reap Lamp', 'price' => 80.00, 'stock' => 3]);
        $buyer = User::factory()->create();

        $this->actingAs($buyer)->post(route('cart.add', $sofa), ['quantity' => 1]);
        $this->actingAs($buyer)->post(route('cart.add', $lamp), ['quantity' => 1]);

        // Selecting pickup for a delivery-only studio is rejected.
        $this->actingAs($buyer)->post(route('checkout.store'), [
            'customer_name' => 'Split Buyer',
            'customer_email' => 'split@example.com',
            'customer_phone' => '555-8080',
            'shipping_address' => 'Street 63, BKK1',
            'shipping_city' => 'Phnom Penh',
            'shipping_postal_code' => '120102',
            'shipping_country' => 'Cambodia',
            'shop_shipping' => [
                (string) $pickupShop->id => Order::SHIPPING_PICKUP,
                (string) $deliveryOnlyShop->id => Order::SHIPPING_PICKUP,
            ],
            'payment_method' => Order::PAYMENT_METHOD_COD,
        ])->assertSessionHasErrors("shop_shipping.{$deliveryOnlyShop->id}");

        // Valid split fulfillment: pickup from Phnom Penh ($0) + standard delivery from Siem Reap (<$150 => $10).
        $this->actingAs($buyer)->post(route('checkout.store'), [
            'customer_name' => 'Split Buyer',
            'customer_email' => 'split@example.com',
            'customer_phone' => '555-8080',
            'shipping_address' => 'Street 63, BKK1',
            'shipping_city' => 'Phnom Penh',
            'shipping_postal_code' => '120102',
            'shipping_country' => 'Cambodia',
            'shop_shipping' => [
                (string) $pickupShop->id => Order::SHIPPING_PICKUP,
                (string) $deliveryOnlyShop->id => Order::SHIPPING_STANDARD,
            ],
            'payment_method' => Order::PAYMENT_METHOD_COD,
        ])->assertRedirect();

        $order = Order::with('shopOrders')->where('customer_email', 'split@example.com')->firstOrFail();
        $this->assertSame(Order::SHIPPING_MIXED, $order->shipping_method);
        $this->assertSame('10.00', $order->shipping_cost);
        $this->assertCount(2, $order->shopOrders);

        // Shop A shipping its portion does NOT overwrite Shop B's pending status.
        $this->actingAs($pickupShop->owner)->patch(route('shop.orders.update-status', $order), [
            'status' => Order::STATUS_SHIPPED,
            'carrier' => 'Virak Buntham',
            'tracking_number' => 'VB-101',
        ])->assertRedirect(route('shop.orders.show', $order));

        $order->refresh();
        $shopAOrder = $order->shopOrders()->where('shop_id', $pickupShop->id)->firstOrFail();
        $shopBOrder = $order->shopOrders()->where('shop_id', $deliveryOnlyShop->id)->firstOrFail();
        $this->assertSame(Order::STATUS_SHIPPED, $shopAOrder->status);
        $this->assertSame('VB-101', $shopAOrder->tracking_number);
        $this->assertSame(Order::STATUS_PENDING, $shopBOrder->status);
        $this->assertSame(Order::STATUS_PROCESSING, $order->status);

        // Shop A sees only its own items on Shop Studio order page.
        $this->actingAs($pickupShop->owner)->get(route('shop.orders.show', $order))
            ->assertOk()
            ->assertSee('Phnom Penh Sofa')
            ->assertDontSee('Siem Reap Lamp');

        // Expired Stripe webhook restores inventory once (idempotent on duplicate event_id).
        config(['services.stripe.webhook_secret' => 'whsec_test_secret']);
        $shopAOrder->update(['status' => Order::STATUS_PENDING]);
        $order->update(['status' => Order::STATUS_PENDING, 'payment_status' => Order::PAYMENT_PENDING]);
        $this->assertSame(4, $sofa->fresh()->stock);
        $this->assertSame(2, $lamp->fresh()->stock);

        $payload = json_encode([
            'id' => 'evt_expired_123',
            'type' => 'checkout.session.expired',
            'data' => [
                'object' => [
                    'id' => 'cs_expired_1',
                    'metadata' => ['order_number' => $order->order_number],
                ],
            ],
        ]);
        $ts = time();
        $sig = hash_hmac('sha256', "{$ts}.{$payload}", 'whsec_test_secret');

        $this->call('POST', route('webhooks.stripe'), [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$ts},v1={$sig}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk()->assertJson(['received' => true, 'duplicate' => false]);

        $this->assertSame(5, $sofa->fresh()->stock);
        $this->assertSame(3, $lamp->fresh()->stock);
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);

        // Duplicate delivery does NOT double-restore stock.
        $this->call('POST', route('webhooks.stripe'), [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$ts},v1={$sig}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk()->assertJson(['received' => true, 'duplicate' => true]);

        $this->assertSame(5, $sofa->fresh()->stock);
    }
}
