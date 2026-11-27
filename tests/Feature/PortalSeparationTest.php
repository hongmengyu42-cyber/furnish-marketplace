<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Review;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalSeparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_based_login_redirects_each_persona_to_its_portal(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'password' => 'secret123']);
        $owner = User::factory()->shopOwner()->create(['password' => 'secret123']);
        $admin = User::factory()->admin()->create(['password' => 'secret123']);

        $this->post('/login', ['email' => $customer->email, 'password' => 'secret123'])
            ->assertRedirect(route('home'));
        $this->post('/logout');

        $this->post('/login', ['email' => $owner->email, 'password' => 'secret123'])
            ->assertRedirect(route('shop.dashboard'));
        $this->post('/logout');

        $this->post('/login', ['email' => $admin->email, 'password' => 'secret123'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_customer_cannot_access_shop_or_admin_portals_and_sees_clean_storefront_ui(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $product = Product::factory()->create(['name' => 'Walnut Dining Chair']);

        $this->actingAs($customer)->get(route('home'))
            ->assertOk()
            ->assertSee('furnish-brand-wordmark')
            ->assertSee('Shopping Cart')
            ->assertDontSee('Shop Studio')
            ->assertDontSee('Admin Console');

        $this->actingAs($customer)->get(route('orders.index'))
            ->assertOk()
            ->assertSee('My Orders')
            ->assertDontSee('workspace-theme-shop')
            ->assertDontSee('workspace-theme-admin');

        $this->actingAs($customer)->get(route('products.show', $product))
            ->assertOk()
            ->assertDontSee('Edit in Shop Studio');

        $this->actingAs($customer)->get(route('shop.dashboard'))->assertForbidden();
        $this->actingAs($customer)->get(route('shop.products.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('shop.orders.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_shop_owner_has_isolated_shop_studio_and_is_blocked_from_admin_governance(): void
    {
        $owner = User::factory()->shopOwner()->create();
        $shop = Shop::factory()->create(['user_id' => $owner->id]);
        $customer = User::factory()->create();
        $product = Product::factory()->create(['shop_id' => $shop->id, 'name' => 'Minimal Oak Bench']);
        $foreignProduct = Product::factory()->create(['name' => 'Warehouse Direct Chair']);
        $trashed = Product::factory()->create(['shop_id' => $shop->id, 'name' => 'Deleted Stool']);
        $trashed->delete();
        $message = ContactMessage::create([
            'name' => 'Visitor',
            'email' => 'visitor@example.com',
            'subject' => 'Inquiry',
            'message' => 'Hello',
        ]);
        $review = Review::create([
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'rating' => 2,
            'comment' => 'Too firm.',
        ]);

        // Allowed inside Shop Studio
        $this->actingAs($owner)->get(route('shop.dashboard'))
            ->assertOk()
            ->assertSee('workspace-theme-shop')
            ->assertSee('Store Overview')
            ->assertDontSee('Admin Console')
            ->assertDontSee('Shopping Cart');

        $this->actingAs($owner)->get(route('shop.products.index'))
            ->assertOk()
            ->assertSee('Minimal Oak Bench')
            ->assertDontSee('Warehouse Direct Chair')
            ->assertSee('workspace-theme-shop');

        $this->actingAs($owner)->get(route('shop.categories.index'))
            ->assertOk()
            ->assertSee('workspace-theme-shop');

        $this->actingAs($owner)->post(route('shop.categories.store'), [
            'name' => 'Entryway',
        ])->assertRedirect(route('shop.categories.index'));
        $this->assertDatabaseHas('categories', ['slug' => 'entryway']);

        $this->actingAs($owner)->post(route('shop.coupons.store'), [
            'code' => 'OWNER10',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
        ])->assertRedirect(route('shop.coupons.index'));
        $this->assertDatabaseHas('coupons', ['code' => 'OWNER10']);

        // Blocked from System Admin Governance routes
        $this->actingAs($owner)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($owner)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($owner)->patch(route('admin.users.update-role', $customer), ['role' => User::ROLE_ADMIN])->assertForbidden();
        $this->actingAs($owner)->get(route('admin.customers.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('admin.products.trashed'))->assertForbidden();
        $this->actingAs($owner)->patch(route('admin.products.restore', $trashed))->assertForbidden();
        $this->actingAs($owner)->patch(route('admin.messages.read', $message))->assertForbidden();
        $this->actingAs($owner)->delete(route('reviews.destroy', $review))->assertForbidden();
    }

    public function test_admin_uses_admin_console_and_can_govern_user_roles_safely(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['name' => 'Promoted Merchant']);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('workspace-theme-admin')
            ->assertSee('Platform Overview')
            ->assertDontSee('Shopping Cart');

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Promoted Merchant');

        // Promote customer to Shop Owner
        $this->actingAs($admin)
            ->patch(route('admin.users.update-role', $customer), ['role' => User::ROLE_SHOP_OWNER])
            ->assertRedirect(route('admin.users.index'));
        $this->assertSame(User::ROLE_SHOP_OWNER, $customer->fresh()->role);

        // Guard against self-demotion
        $this->actingAs($admin)
            ->patch(route('admin.users.update-role', $admin), ['role' => User::ROLE_CUSTOMER])
            ->assertSessionHas('error');
        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);
    }
}
