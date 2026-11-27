<?php

namespace Tests\Feature;

use App\Mail\NewShopOrderMail;
use App\Mail\OrderConfirmationMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Mail\ShopStatusUpdatedMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class NotificationsAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_verification_email_and_enforces_verified_actions(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Sokha Buyer',
            'email' => 'sokha@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('home'));

        $user = User::where('email', 'sokha@example.com')->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);

        $product = Product::factory()->create(['name' => 'Rattan Lounge Chair']);

        // Unverified users see reminder banner and cannot post reviews until verified.
        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Verify your email');

        $this->actingAs($user)
            ->post(route('reviews.store', $product), [
                'rating' => 5,
                'comment' => 'Great finish.',
            ])
            ->assertRedirect(route('verification.notice'));

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->actingAs($user)->get($verificationUrl)->assertRedirect(route('home'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        // Verified user can submit review and changing email resets verification.
        $this->actingAs($user)
            ->post(route('reviews.store', $product), [
                'rating' => 5,
                'comment' => 'Crafted with solid oak.',
            ])
            ->assertRedirect(route('products.show', $product));

        $this->actingAs($user)->patch(route('account.update'), [
            'name' => 'Sokha Buyer',
            'email' => 'sokha-new@example.com',
        ])->assertRedirect(route('account.edit'));

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        Notification::assertSentToTimes($user, VerifyEmail::class, 2);
    }

    public function test_unverified_shop_owner_must_verify_before_opening_shop_studio(): void
    {
        $unverifiedOwner = User::factory()->shopOwner()->unverified()->create();

        $this->actingAs($unverifiedOwner)
            ->get(route('shop.dashboard'))
            ->assertRedirect(route('verification.notice'));

        $verifiedOwner = User::factory()->shopOwner()->create();

        $this->actingAs($verifiedOwner)
            ->get(route('shop.dashboard'))
            ->assertOk();
    }

    public function test_transactional_emails_queue_for_merchants_order_updates_and_shop_verification(): void
    {
        Mail::fake();

        $this->assertTrue(is_subclass_of(OrderStatusUpdatedMail::class, ShouldQueue::class));
        $this->assertTrue(is_subclass_of(NewShopOrderMail::class, ShouldQueue::class));
        $this->assertTrue(is_subclass_of(ShopStatusUpdatedMail::class, ShouldQueue::class));

        $admin = User::factory()->admin()->create();
        $shopA = Shop::factory()->create([
            'name' => 'Phnom Penh Atelier',
            'email' => 'pp-studio@example.com',
            'city' => 'Phnom Penh',
        ]);
        $shopB = Shop::factory()->create([
            'name' => 'Siem Reap Joinery',
            'email' => 'sr-studio@example.com',
            'city' => 'Siem Reap',
        ]);

        $sofa = Product::factory()->create(['shop_id' => $shopA->id, 'name' => 'Mekong Sofa', 'price' => 200, 'stock' => 5]);
        $lamp = Product::factory()->create(['shop_id' => $shopB->id, 'name' => 'Angkor Lamp', 'price' => 80, 'stock' => 4]);
        $buyer = User::factory()->create(['email' => 'buyer-alert@example.com']);

        $this->actingAs($buyer)->post(route('cart.add', $sofa), ['quantity' => 1]);
        $this->actingAs($buyer)->post(route('cart.add', $lamp), ['quantity' => 1]);
        $this->actingAs($buyer)->post(route('checkout.store'), [
            'customer_name' => 'Sovann Buyer',
            'customer_email' => 'buyer-alert@example.com',
            'customer_phone' => '+855 12 345 678',
            'shipping_address' => 'No. 142 Street 51',
            'shipping_city' => 'Phnom Penh',
            'shipping_postal_code' => '120102',
            'shipping_country' => 'Cambodia',
            'shop_shipping' => [
                (string) $shopA->id => Order::SHIPPING_PICKUP,
                (string) $shopB->id => Order::SHIPPING_STANDARD,
            ],
            'payment_method' => Order::PAYMENT_METHOD_COD,
        ])->assertRedirect();

        Mail::assertQueued(OrderConfirmationMail::class, fn ($m) => $m->hasTo('buyer-alert@example.com'));
        Mail::assertQueued(NewShopOrderMail::class, fn ($m) => $m->hasTo('pp-studio@example.com') && $m->shopOrder->shop_id === $shopA->id);
        Mail::assertQueued(NewShopOrderMail::class, fn ($m) => $m->hasTo('sr-studio@example.com') && $m->shopOrder->shop_id === $shopB->id);

        $order = Order::where('customer_email', 'buyer-alert@example.com')->firstOrFail();

        // Studio status update queues OrderStatusUpdatedMail with tracking details.
        $this->actingAs($shopB->owner)->patch(route('shop.orders.update-status', $order), [
            'status' => Order::STATUS_SHIPPED,
            'carrier' => 'Virak Buntham',
            'tracking_number' => 'VB-2026',
        ])->assertRedirect();

        Mail::assertQueued(OrderStatusUpdatedMail::class, function (OrderStatusUpdatedMail $mail): bool {
            return $mail->hasTo('buyer-alert@example.com')
                && $mail->shopOrder !== null
                && $mail->shopOrder->status === Order::STATUS_SHIPPED
                && $mail->shopOrder->tracking_number === 'VB-2026';
        });

        // Admin shop verification & suspension queue ShopStatusUpdatedMail to the shop owner.
        $pendingShop = Shop::factory()->pendingVerification()->create([
            'name' => 'Kampong Cham Timber',
            'city' => 'Kampong Cham',
        ]);

        $this->actingAs($admin)->patch(route('admin.shops.verify', $pendingShop))->assertRedirect();
        $this->actingAs($admin)->patch(route('admin.shops.toggle-active', $pendingShop))->assertRedirect();

        Mail::assertQueued(ShopStatusUpdatedMail::class, fn (ShopStatusUpdatedMail $m) => $m->hasTo($pendingShop->owner->email) && $m->eventType === 'verified');
        Mail::assertQueued(ShopStatusUpdatedMail::class, fn (ShopStatusUpdatedMail $m) => $m->hasTo($pendingShop->owner->email) && $m->eventType === 'suspended');
    }
}
