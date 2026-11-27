<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmationMail;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CartAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_add_update_remove_and_clear_cart(): void
    {
        $chair = Product::factory()->create(['name' => 'Lounge Chair', 'price' => 50.00]);
        $lamp = Product::factory()->create(['name' => 'Floor Lamp', 'price' => 40.00]);

        $this->post(route('cart.add', $chair), ['quantity' => 2])->assertRedirect();
        $this->post(route('cart.add', $lamp))->assertRedirect();

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Lounge Chair')
            ->assertSee('Floor Lamp')
            ->assertSee('$140.00');

        $this->patch(route('cart.update', $chair), ['quantity' => 3])->assertRedirect(route('cart.index'));
        $this->delete(route('cart.remove', $lamp))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success', 'Floor Lamp removed from cart.');

        // Consume one-time flash alert, then verify Floor Lamp is gone from the cart table
        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('$150.00');

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('$150.00')
            ->assertDontSee('Floor Lamp');

        $this->delete(route('cart.clear'))->assertRedirect(route('cart.index'));
        $this->get(route('cart.index'))->assertSee('Your cart is empty');
    }

    public function test_guest_session_cart_merges_into_user_database_cart_on_login(): void
    {
        $product = Product::factory()->create(['price' => 80.00]);
        $user = User::factory()->create(['password' => 'password123']);

        $this->post(route('cart.add', $product), ['quantity' => 2]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    public function test_guest_can_complete_cod_checkout_and_only_session_owner_can_view_confirmation(): void
    {
        Mail::fake();

        $product = Product::factory()->create(['name' => 'Oak Desk', 'price' => 100.00]);
        $this->post(route('cart.add', $product), ['quantity' => 1]);

        $response = $this->post(route('checkout.store'), [
            'customer_name' => 'Guest Buyer',
            'customer_email' => 'guest@example.com',
            'customer_phone' => '555-0199',
            'shipping_address' => '742 Evergreen Terrace',
            'shipping_city' => 'Springfield',
            'shipping_postal_code' => '62704',
            'shipping_country' => 'United States',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_COD,
        ]);

        $order = Order::where('customer_email', 'guest@example.com')->firstOrFail();
        $response->assertRedirect(route('checkout.success', $order));

        $this->assertSame('100.00', $order->subtotal);
        $this->assertSame('10.00', $order->shipping_cost);
        $this->assertSame('8.00', $order->tax_amount);
        $this->assertSame('118.00', $order->total);
        $this->assertSame(Order::PAYMENT_PENDING, $order->payment_status);

        Mail::assertQueued(OrderConfirmationMail::class, fn ($mail) => $mail->hasTo('guest@example.com'));

        $this->get(route('checkout.success', $order))
            ->assertOk()
            ->assertSee($order->order_number);

        // Another user cannot view this guest order
        $otherUser = User::factory()->create();
        $this->actingAs($otherUser)
            ->get(route('checkout.success', $order))
            ->assertForbidden();
    }

    public function test_authenticated_customer_card_checkout_and_admin_fulfillment(): void
    {
        Mail::fake();

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $otherCustomer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['price' => 200.00]);

        CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($customer)->post(route('checkout.store'), [
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '555-1234',
            'shipping_address' => '100 Main St',
            'shipping_city' => 'Austin',
            'shipping_postal_code' => '78701',
            'shipping_country' => 'United States',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_CARD,
        ])->assertRedirect();

        $order = Order::where('user_id', $customer->id)->firstOrFail();
        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertSame(Order::STATUS_PROCESSING, $order->status);
        $this->assertSame('0.00', $order->shipping_cost); // Free shipping over $150
        $this->assertDatabaseCount('cart_items', 0);

        $this->actingAs($customer)->get(route('orders.show', $order))->assertOk();
        $this->actingAs($otherCustomer)->get(route('orders.show', $order))->assertForbidden();

        // Customer cannot update status; Admin can
        $this->actingAs($customer)
            ->patch(route('orders.update-status', $order), [
                'status' => Order::STATUS_SHIPPED,
                'payment_status' => Order::PAYMENT_PAID,
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('orders.update-status', $order), [
                'status' => Order::STATUS_SHIPPED,
                'payment_status' => Order::PAYMENT_PAID,
            ])
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(Order::STATUS_SHIPPED, $order->fresh()->status);
    }

    public function test_stripe_webhook_verifies_signature_and_marks_order_paid(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test_secret']);

        $order = Order::create([
            'order_number' => 'ORD-TEST-WEBHOOK',
            'customer_name' => 'Stripe Buyer',
            'customer_email' => 'stripe@example.com',
            'customer_phone' => '555-0000',
            'shipping_address' => '1 Market St',
            'shipping_city' => 'SF',
            'shipping_postal_code' => '94105',
            'shipping_country' => 'US',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_CARD,
            'payment_status' => Order::PAYMENT_PENDING,
            'status' => Order::STATUS_PENDING,
            'subtotal' => 100,
            'shipping_cost' => 10,
            'tax_amount' => 8,
            'total' => 118,
        ]);

        $payload = json_encode([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_123',
                    'payment_intent' => 'pi_test_456',
                    'metadata' => ['order_number' => $order->order_number],
                ],
            ],
        ]);

        $timestamp = time();
        $sig = hash_hmac('sha256', "{$timestamp}.{$payload}", 'whsec_test_secret');

        $this->call(
            'POST',
            route('webhooks.stripe'),
            [],
            [],
            [],
            ['HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$sig}", 'CONTENT_TYPE' => 'application/json'],
            $payload
        )->assertOk();

        $order->refresh();
        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertSame(Order::STATUS_PROCESSING, $order->status);
        $this->assertSame('pi_test_456', $order->payment_reference);
    }
}
