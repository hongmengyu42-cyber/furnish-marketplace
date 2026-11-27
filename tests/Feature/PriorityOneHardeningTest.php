<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriorityOneHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_and_suspended_studio_products_are_hidden_from_api_product_page_and_sitemap(): void
    {
        $category = Category::create(['name' => 'Seating', 'slug' => 'seating']);
        $verifiedShop = Shop::factory()->create(['name' => 'Visible PP Studio', 'city' => 'Phnom Penh', 'is_verified' => true, 'is_active' => true]);
        $pendingShop = Shop::factory()->pendingVerification()->create(['name' => 'Hidden SR Studio', 'city' => 'Siem Reap']);
        $suspendedShop = Shop::factory()->create(['name' => 'Suspended KC Studio', 'city' => 'Kampong Cham', 'is_verified' => true, 'is_active' => false]);

        $publicProduct = Product::factory()->create(['shop_id' => $verifiedShop->id, 'category_id' => $category->id, 'name' => 'Visible Teak Bench']);
        $pendingProduct = Product::factory()->create(['shop_id' => $pendingShop->id, 'category_id' => $category->id, 'name' => 'Unverified Rosewood Desk']);
        $suspendedProduct = Product::factory()->create(['shop_id' => $suspendedShop->id, 'category_id' => $category->id, 'name' => 'Suspended Lounge Sofa']);

        // Public API hides unverified/suspended items & excludes them from category counts.
        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Visible Teak Bench'])
            ->assertJsonMissing(['name' => 'Unverified Rosewood Desk'])
            ->assertJsonMissing(['name' => 'Suspended Lounge Sofa']);

        $this->getJson('/api/products/'.$publicProduct->id)->assertOk();
        $this->getJson('/api/products/'.$pendingProduct->id)->assertNotFound();
        $this->getJson('/api/products/'.$suspendedProduct->id)->assertNotFound();
        $this->getJson('/api/categories')->assertOk()->assertJsonFragment(['slug' => 'seating', 'products_count' => 1]);

        // Direct product show page blocks public visitors with 404, while studio owner & admin can preview.
        $this->get(route('products.show', $pendingProduct))->assertNotFound();
        $this->get(route('products.show', $suspendedProduct))->assertNotFound();
        $this->actingAs($pendingShop->owner)->get(route('products.show', $pendingProduct))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('products.show', $suspendedProduct))->assertOk();

        // Sitemap exports verified showrooms + public onboarding/tracking URLs, excluding hidden shop items.
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee(route('shops.index'), false)
            ->assertSee(route('shops.show', $verifiedShop), false)
            ->assertSee(route('products.show', $publicProduct), false)
            ->assertDontSee(route('products.show', $pendingProduct), false)
            ->assertDontSee(route('products.show', $suspendedProduct), false);
    }

    public function test_studio_coupons_are_isolated_per_shop_and_discount_only_matching_shop_items(): void
    {
        $shopA = Shop::factory()->create(['name' => 'Studio A Phnom Penh', 'city' => 'Phnom Penh']);
        $shopB = Shop::factory()->create(['name' => 'Studio B Kampong Cham', 'city' => 'Kampong Cham']);

        $itemA = Product::factory()->create(['shop_id' => $shopA->id, 'name' => 'Studio A Sofa', 'price' => 200.00, 'stock' => 5]);
        $itemB = Product::factory()->create(['shop_id' => $shopB->id, 'name' => 'Studio B Lamp', 'price' => 100.00, 'stock' => 5]);

        // Shop A creates its own coupon in Shop Studio -> automatically scoped to shopA->id.
        $this->actingAs($shopA->owner)->post(route('shop.coupons.store'), [
            'code' => 'STUDIOA20',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 20,
        ])->assertRedirect(route('shop.coupons.index'));

        $couponA = Coupon::where('code', 'STUDIOA20')->firstOrFail();
        $this->assertSame($shopA->id, $couponA->shop_id);

        // Marketplace coupon created by Admin cannot be toggled or deleted by Shop A.
        $adminCoupon = Coupon::create(['code' => 'PLATFORM10', 'type' => Coupon::TYPE_PERCENT, 'value' => 10, 'is_active' => true]);

        $this->actingAs($shopA->owner)->get(route('shop.coupons.index'))->assertOk()->assertSee('STUDIOA20')->assertDontSee('PLATFORM10');
        $this->actingAs($shopB->owner)->patch(route('shop.coupons.toggle', $couponA))->assertForbidden();
        $this->actingAs($shopA->owner)->delete(route('shop.coupons.destroy', $adminCoupon))->assertForbidden();

        // Buyer with ONLY Shop B item cannot apply STUDIOA20.
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->post(route('cart.add', $itemB), ['quantity' => 1]);
        $this->actingAs($buyer)->post(route('cart.coupon.apply'), ['coupon_code' => 'STUDIOA20'])->assertSessionHas('error');

        // Buyer adds Shop A item too ($200 A + $100 B = $300) -> 20% applies ONLY to $200 Shop A ($40 discount, not $60).
        $this->actingAs($buyer)->post(route('cart.add', $itemA), ['quantity' => 1]);
        $this->actingAs($buyer)->post(route('cart.coupon.apply'), ['coupon_code' => 'STUDIOA20'])->assertSessionHas('success');

        $this->actingAs($buyer)->post(route('checkout.store'), [
            'customer_name' => 'Coupon Scope Buyer',
            'customer_email' => 'scopedcoupon@example.com',
            'customer_phone' => '+855 12 333 444',
            'shipping_address' => 'Street 51',
            'shipping_city' => 'Phnom Penh',
            'shipping_postal_code' => '120102',
            'shipping_country' => 'Cambodia',
            'shop_shipping' => [
                (string) $shopA->id => Order::SHIPPING_STANDARD,
                (string) $shopB->id => Order::SHIPPING_STANDARD,
            ],
            'payment_method' => Order::PAYMENT_METHOD_COD,
        ])->assertRedirect();

        $order = Order::with('shopOrders')->where('customer_email', 'scopedcoupon@example.com')->firstOrFail();
        $this->assertSame('40.00', $order->discount_amount);

        $subA = $order->shopOrders->firstWhere('shop_id', $shopA->id);
        $subB = $order->shopOrders->firstWhere('shop_id', $shopB->id);
        $this->assertSame('40.00', $subA->discount_amount);
        $this->assertSame('0.00', $subB->discount_amount);
    }

    public function test_api_responses_include_rate_limit_and_csp_headers(): void
    {
        $response = $this->getJson('/api/products');
        $response->assertOk();
        $this->assertNotNull($response->headers->get('X-RateLimit-Limit'));
        $this->assertStringContainsString("default-src 'self'", (string) $response->headers->get('Content-Security-Policy'));
    }
}
