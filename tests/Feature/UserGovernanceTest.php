<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\MerchantApplication;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Shop;
use App\Models\ShopPayout;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UserGovernanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_suspend_and_reactivate_user_and_suspension_blocks_access(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create([
            'name' => 'Suspended Shopper',
            'email' => 'shopper@example.com',
            'password' => 'secret123',
        ]);

        DB::table('sessions')->insert([
            'id' => 'sess-customer-1',
            'user_id' => $customer->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'test',
            'last_activity' => time(),
        ]);

        // Suspend user while preserving role filter on redirect
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $customer), [
                'filter_role' => User::ROLE_CUSTOMER,
            ])
            ->assertRedirect(route('admin.users.index', ['role' => User::ROLE_CUSTOMER]))
            ->assertSessionHas('success');

        $customer->refresh();
        $this->assertTrue($customer->isSuspended());
        $this->assertNotNull($customer->suspended_at);
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-customer-1']);

        // Suspended filter view shows the suspended account
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['status' => 'suspended']))
            ->assertOk()
            ->assertSee('Suspended Shopper');

        // Active session middleware immediately logs out a suspended user on web requests
        $this->actingAs($customer)
            ->get(route('account.edit'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();

        // Password login is rejected while suspended
        $this->from('/login')
            ->post('/login', [
                'email' => 'shopper@example.com',
                'password' => 'secret123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Google OAuth login is rejected while suspended
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);

        $redirectResponse = $this->get(route('auth.google.redirect'));
        parse_str((string) parse_url((string) $redirectResponse->headers->get('Location'), PHP_URL_QUERY), $query);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-access-token']),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'suspended-sub-1',
                'email' => 'shopper@example.com',
                'email_verified' => true,
                'name' => 'Suspended Shopper',
            ]),
        ]);

        $this->get(route('auth.google.callback', ['code' => 'code-1', 'state' => $query['state']]))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();
        $this->assertNull($customer->fresh()->google_id);

        // Reactivate user and restore login ability
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $customer))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertFalse($customer->fresh()->isSuspended());

        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', [
            'email' => 'shopper@example.com',
            'password' => 'secret123',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($customer->fresh());
    }

    public function test_admin_can_delete_empty_account_and_is_blocked_when_marketplace_history_exists(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        // 1. Empty user with only cart/wishlist items can be safely deleted
        $spamUser = User::factory()->create(['email' => 'spam-empty@example.com']);
        CartItem::create(['user_id' => $spamUser->id, 'product_id' => $product->id, 'quantity' => 1]);
        Wishlist::create(['user_id' => $spamUser->id, 'product_id' => $product->id]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $spamUser))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $spamUser->id]);
        $this->assertDatabaseMissing('cart_items', ['user_id' => $spamUser->id]);
        $this->assertDatabaseMissing('wishlists', ['user_id' => $spamUser->id]);

        // 2. Customer with order history cannot be deleted
        $buyer = User::factory()->create();
        Order::create([
            'order_number' => 'ORD-GOV-001',
            'user_id' => $buyer->id,
            'customer_name' => $buyer->name,
            'customer_email' => $buyer->email,
            'customer_phone' => '555-0101',
            'shipping_address' => '100 Main St',
            'shipping_city' => 'Phnom Penh',
            'shipping_postal_code' => '120102',
            'shipping_country' => 'Cambodia',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_COD,
            'payment_status' => Order::PAYMENT_PENDING,
            'status' => Order::STATUS_PENDING,
            'subtotal' => 50.00,
            'discount_amount' => 0,
            'shipping_cost' => 5.00,
            'tax_amount' => 0,
            'total' => 55.00,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $buyer))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $buyer->id]);

        // 3. Shop Owner with a shop cannot be deleted
        $owner = User::factory()->shopOwner()->create();
        $shop = Shop::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $owner))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $owner->id]);
        $this->assertDatabaseHas('shops', ['id' => $shop->id]);

        // 4. Reviewer cannot be deleted
        $reviewer = User::factory()->create();
        Review::create([
            'product_id' => $product->id,
            'user_id' => $reviewer->id,
            'rating' => 5,
            'title' => 'Great finish',
            'comment' => 'Solid craft.',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $reviewer))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $reviewer->id]);

        // 5. Applicant cannot be deleted
        $applicant = User::factory()->create();
        MerchantApplication::create([
            'user_id' => $applicant->id,
            'shop_name' => 'Kampot Timber',
            'phone' => '555-0202',
            'address_line' => '12 River Rd',
            'city' => 'Kampot',
            'country' => 'Cambodia',
            'pitch' => 'Custom handcrafted teak joinery.',
            'status' => MerchantApplication::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $applicant))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $applicant->id]);

        // 6. Former admin referenced on a ShopPayout audit record cannot be deleted
        $treasuryAdmin = User::factory()->admin()->create();
        ShopPayout::create([
            'reference_number' => 'PAY-TEST-0001',
            'shop_id' => $shop->id,
            'gross_amount' => 100.00,
            'platform_fee_amount' => 10.00,
            'net_amount' => 90.00,
            'status' => ShopPayout::STATUS_PAID,
            'payout_method' => 'bank_transfer',
            'paid_by' => $treasuryAdmin->id,
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $treasuryAdmin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $treasuryAdmin->id]);
    }

    public function test_admin_guards_self_last_active_admin_and_blocks_non_admins(): void
    {
        $admin = User::factory()->admin()->create();
        $suspendedAdmin = User::factory()->admin()->suspended()->create();
        $owner = User::factory()->shopOwner()->create();
        $customer = User::factory()->create();

        // Non-admins receive 403 Forbidden
        $this->actingAs($customer)
            ->patch(route('admin.users.toggle-active', $owner))
            ->assertForbidden();

        $this->actingAs($owner)
            ->delete(route('admin.users.destroy', $customer))
            ->assertForbidden();

        // Self-suspend and self-delete are blocked
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $admin))
            ->assertSessionHas('error');
        $this->assertFalse($admin->fresh()->isSuspended());

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Another active admin is required before demoting the only active admin (suspended admin does not count)
        $this->actingAs($admin)
            ->patch(route('admin.users.update-role', $admin), ['role' => User::ROLE_CUSTOMER])
            ->assertSessionHas('error');
        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);

        // Clean suspended admin can still be deleted when another active admin exists
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $suspendedAdmin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $suspendedAdmin->id]);
    }
}
