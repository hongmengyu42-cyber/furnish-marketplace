<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class CustomerPortalAndAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_update_profile_address_and_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password123']);

        $this->actingAs($user)->patch(route('account.update'), [
            'name' => 'Updated Buyer',
            'email' => $user->email,
            'phone' => '555-8888',
            'shipping_address' => '450 Elm St',
            'shipping_city' => 'Denver',
            'shipping_postal_code' => '80202',
            'shipping_country' => 'United States',
        ])->assertRedirect(route('account.edit'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Buyer',
            'shipping_city' => 'Denver',
        ]);

        $this->actingAs($user)->patch(route('account.password'), [
            'current_password' => 'old-password123',
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])->assertRedirect(route('account.edit'));

        $this->assertTrue(Hash::check('new-password123', $user->fresh()->password));
    }

    public function test_user_can_reset_password_via_token(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.com']);
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk();

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('brand-new-pass', $user->fresh()->password));
    }

    public function test_customer_can_toggle_wishlist_and_submit_verified_review(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Velvet Armchair']);

        $this->actingAs($customer)
            ->post(route('wishlist.toggle', $product))
            ->assertRedirect();

        $this->actingAs($customer)
            ->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee('Velvet Armchair');

        $order = Order::create([
            'order_number' => 'ORD-VERIFIED-1',
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '555-1111',
            'shipping_address' => '12 Oak St',
            'shipping_city' => 'Chicago',
            'shipping_postal_code' => '60601',
            'shipping_country' => 'US',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_COD,
            'payment_status' => Order::PAYMENT_PENDING,
            'status' => Order::STATUS_DELIVERED,
            'subtotal' => 100,
            'shipping_cost' => 10,
            'tax_amount' => 8,
            'total' => 118,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 100,
            'quantity' => 1,
            'line_total' => 100,
        ]);

        $this->actingAs($customer)->post(route('reviews.store', $product), [
            'rating' => 5,
            'title' => 'Love it',
            'comment' => 'Super comfortable and sturdy.',
        ])->assertRedirect(route('products.show', $product));

        $review = Review::where('product_id', $product->id)->where('user_id', $customer->id)->firstOrFail();
        $this->assertTrue($review->is_verified_purchase);
    }

    public function test_contact_form_newsletter_and_admin_dashboard_access(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'Visitor',
            'email' => 'visitor@example.com',
            'subject' => 'Custom Sizing',
            'message' => 'Do you offer custom table lengths?',
        ])->assertRedirect(route('contact'));

        $this->assertDatabaseHas('contact_messages', ['email' => 'visitor@example.com', 'is_read' => false]);

        $this->post(route('newsletter.store'), ['email' => 'NEWS@Example.com'])->assertRedirect();
        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'news@example.com']);

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Custom Sizing');

        $message = ContactMessage::firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.messages.read', $message))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertTrue($message->fresh()->is_read);
    }
}
