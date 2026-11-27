<?php

namespace Tests\Feature;

use App\Mail\NewsletterWelcomeMail;
use App\Mail\ShopPayoutPaidMail;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopOrder;
use App\Models\ShopPayout;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CommercialMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_shop_zone_shipping_and_interprovince_surcharge_apply_by_destination_city(): void
    {
        $siemReapShop = Shop::factory()->create([
            'name' => 'Siem Reap Teak',
            'city' => 'Siem Reap',
            'standard_shipping_fee' => 8.00,
            'free_shipping_threshold' => 300.00,
            'express_shipping_fee' => 20.00,
            'interprovince_surcharge' => 15.00,
        ]);
        $table = Product::factory()->create(['shop_id' => $siemReapShop->id, 'price' => 200.00, 'stock' => 5]);

        // Cross-city delivery (Siem Reap -> Phnom Penh): $8 standard + $15 surcharge = $23.00
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->post(route('cart.add', $table), ['quantity' => 1]);
        $this->actingAs($buyer)->post(route('checkout.store'), [
            'customer_name' => 'PP Buyer',
            'customer_email' => 'ppfreight@example.com',
            'customer_phone' => '+855 12 000 111',
            'shipping_address' => '142 Street 51',
            'shipping_city' => 'Phnom Penh',
            'shipping_postal_code' => '120102',
            'shipping_country' => 'Cambodia',
            'shop_shipping' => [(string) $siemReapShop->id => Order::SHIPPING_STANDARD],
            'payment_method' => Order::PAYMENT_METHOD_COD,
        ])->assertRedirect();

        $crossOrder = Order::where('customer_email', 'ppfreight@example.com')->firstOrFail();
        $this->assertSame('23.00', $crossOrder->shipping_cost);

        // Local same-city delivery (Siem Reap -> Siem Reap): $8.00 without surcharge
        $this->actingAs($buyer)->post(route('cart.add', $table), ['quantity' => 1]);
        $this->actingAs($buyer)->post(route('checkout.store'), [
            'customer_name' => 'SR Local Buyer',
            'customer_email' => 'srlocal@example.com',
            'customer_phone' => '+855 12 000 222',
            'shipping_address' => '24 Wat Bo',
            'shipping_city' => 'Siem Reap',
            'shipping_postal_code' => '171204',
            'shipping_country' => 'Cambodia',
            'shop_shipping' => [(string) $siemReapShop->id => Order::SHIPPING_STANDARD],
            'payment_method' => Order::PAYMENT_METHOD_COD,
        ])->assertRedirect();

        $localOrder = Order::where('customer_email', 'srlocal@example.com')->firstOrFail();
        $this->assertSame('8.00', $localOrder->shipping_cost);
    }

    public function test_platform_commission_and_admin_payout_settlement_ledger(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $shop = Shop::factory()->create([
            'name' => 'Phnom Penh Studio',
            'email' => 'payout-shop@example.com',
            'city' => 'Phnom Penh',
            'commission_rate_override' => 12.00,
        ]);
        $sofa = Product::factory()->create(['shop_id' => $shop->id, 'price' => 200.00, 'stock' => 5]);
        $buyer = User::factory()->create();

        $this->actingAs($buyer)->post(route('cart.add', $sofa), ['quantity' => 1]);
        $this->actingAs($buyer)->post(route('checkout.store'), [
            'customer_name' => 'Card Buyer',
            'customer_email' => 'payoutbuyer@example.com',
            'customer_phone' => '+855 12 444 555',
            'shipping_address' => 'Street 63',
            'shipping_city' => 'Phnom Penh',
            'shipping_postal_code' => '120102',
            'shipping_country' => 'Cambodia',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_CARD,
        ])->assertRedirect();

        $shopOrder = ShopOrder::where('shop_id', $shop->id)->firstOrFail();
        $this->assertSame('12.00', $shopOrder->platform_fee_rate);
        $this->assertSame('24.00', $shopOrder->platform_fee_amount); // 12% of $200
        $this->assertSame('176.00', $shopOrder->net_payout_amount);
        $this->assertSame(ShopOrder::PAYOUT_READY, $shopOrder->payout_status);

        // Shop Owner sees earnings ledger under Shop Studio
        $this->actingAs($shop->owner)
            ->get(route('shop.payouts.index'))
            ->assertOk()
            ->assertSee('$176.00');

        // Shop Owner cannot settle payouts
        $this->actingAs($shop->owner)
            ->post(route('admin.payouts.settle', $shop), ['payout_method' => 'bank_transfer'])
            ->assertForbidden();

        // Admin settles payout -> creates ShopPayout, marks paid, notifies studio
        $this->actingAs($admin)
            ->post(route('admin.payouts.settle', $shop), [
                'payout_method' => 'bank_transfer',
                'payout_reference' => 'ABA-998877',
            ])
            ->assertRedirect();

        $payout = ShopPayout::where('shop_id', $shop->id)->firstOrFail();
        $this->assertSame('24.00', $payout->platform_fee_amount);
        $this->assertSame('176.00', $payout->net_amount);
        $this->assertSame(ShopOrder::PAYOUT_PAID, $shopOrder->fresh()->payout_status);
        $this->assertSame($payout->id, $shopOrder->fresh()->shop_payout_id);
        Mail::assertQueued(ShopPayoutPaidMail::class, fn (ShopPayoutPaidMail $m) => $m->hasTo('payout-shop@example.com'));
    }

    public function test_newsletter_welcome_unsubscribe_admin_list_and_csv_export(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $owner = User::factory()->shopOwner()->create();

        $this->post(route('newsletter.store'), ['email' => 'Reader@Example.com'])->assertRedirect();

        $subscriber = NewsletterSubscriber::where('email', 'reader@example.com')->firstOrFail();
        $this->assertNotEmpty($subscriber->unsubscribe_token);
        $this->assertTrue($subscriber->isActive());
        Mail::assertQueued(NewsletterWelcomeMail::class, fn ($m) => $m->hasTo('reader@example.com'));

        // Shop Owner forbidden from Admin subscriber list
        $this->actingAs($owner)->get(route('admin.subscribers.index'))->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.subscribers.index'))
            ->assertOk()
            ->assertSee('reader@example.com');

        $csv = $this->actingAs($admin)->get(route('admin.subscribers.export'));
        $csv->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('reader@example.com', $csv->streamedContent());

        // One-click unsubscribe token marks unsubscribed
        $this->get(route('newsletter.unsubscribe', $subscriber->unsubscribe_token))->assertRedirect(route('home'));
        $this->assertFalse($subscriber->fresh()->isActive());
    }
}
