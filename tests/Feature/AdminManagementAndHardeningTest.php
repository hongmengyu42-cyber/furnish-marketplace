<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmationMail;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminManagementAndHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_categories_and_non_empty_category_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.categories.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Dining Room',
                'description' => 'Tables and dining chairs.',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::where('slug', 'dining-room')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.categories.update', $category), [
                'name' => 'Dining Sets',
                'slug' => 'dining-sets',
                'description' => 'Updated description.',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $category->refresh();
        $this->assertSame('dining-sets', $category->slug);
        $this->assertSame('Dining Sets', $category->name);

        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $product->forceDelete();

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_admin_can_view_restore_and_force_delete_trashed_products(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Walnut Bookcase']);
        $product->delete();

        $this->actingAs($customer)
            ->get(route('admin.products.trashed'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.products.trashed'))
            ->assertOk()
            ->assertSee('Walnut Bookcase');

        $this->actingAs($admin)
            ->patch(route('admin.products.restore', $product))
            ->assertRedirect(route('admin.products.trashed'));

        $this->assertFalse($product->fresh()->trashed());

        $product->delete();

        $this->actingAs($admin)
            ->delete(route('admin.products.force-delete', $product))
            ->assertRedirect(route('admin.products.trashed'));

        $this->assertNull(Product::withTrashed()->find($product->id));
    }

    public function test_admin_customer_directory_shows_order_counts_and_lifetime_spend(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Store Admin', 'email' => 'store-admin@example.com']);
        User::factory()->admin()->create(['name' => 'Hidden Admin', 'email' => 'boss-hidden@example.com']);
        $alice = User::factory()->create(['name' => 'Alice Buyer', 'email' => 'alice@example.com']);
        $bob = User::factory()->create(['name' => 'Bob Browser', 'email' => 'bob@example.com']);

        Order::create([
            'order_number' => 'ORD-ALICE-001',
            'user_id' => $alice->id,
            'customer_name' => $alice->name,
            'customer_email' => $alice->email,
            'customer_phone' => '555-1111',
            'shipping_address' => '1 Elm St',
            'shipping_city' => 'Austin',
            'shipping_postal_code' => '78701',
            'shipping_country' => 'US',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_COD,
            'payment_status' => Order::PAYMENT_PENDING,
            'status' => Order::STATUS_PROCESSING,
            'subtotal' => 200.00,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'tax_amount' => 16.00,
            'total' => 216.00,
        ]);

        Order::create([
            'order_number' => 'ORD-ALICE-002',
            'user_id' => $alice->id,
            'customer_name' => $alice->name,
            'customer_email' => $alice->email,
            'customer_phone' => '555-1111',
            'shipping_address' => '1 Elm St',
            'shipping_city' => 'Austin',
            'shipping_postal_code' => '78701',
            'shipping_country' => 'US',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_COD,
            'payment_status' => Order::PAYMENT_PENDING,
            'status' => Order::STATUS_CANCELLED,
            'subtotal' => 100.00,
            'discount_amount' => 0,
            'shipping_cost' => 10.00,
            'tax_amount' => 8.00,
            'total' => 118.00,
        ]);

        $this->actingAs($alice)
            ->get(route('admin.customers.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Alice Buyer')
            ->assertSee('$216.00')
            ->assertSee('Bob Browser')
            ->assertDontSee('boss-hidden@example.com');

        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['search' => 'alice']))
            ->assertOk()
            ->assertSee('Alice Buyer')
            ->assertDontSee('Bob Browser');
    }

    public function test_security_headers_and_queued_order_confirmation_mail(): void
    {
        $response = $this->get(route('home'));
        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('X-XSS-Protection', '1; mode=block');

        $this->assertTrue(is_subclass_of(OrderConfirmationMail::class, ShouldQueue::class));

        Mail::fake();
        $product = Product::factory()->create(['price' => 100.00, 'stock' => 5]);
        $this->post(route('cart.add', $product), ['quantity' => 1]);
        $this->post(route('checkout.store'), [
            'customer_name' => 'Queue Buyer',
            'customer_email' => 'queue@example.com',
            'customer_phone' => '555-7777',
            'shipping_address' => '10 Queue Rd',
            'shipping_city' => 'Austin',
            'shipping_postal_code' => '78701',
            'shipping_country' => 'US',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_COD,
        ])->assertRedirect();

        Mail::assertQueued(OrderConfirmationMail::class, fn ($mail) => $mail->hasTo('queue@example.com'));
    }
}
