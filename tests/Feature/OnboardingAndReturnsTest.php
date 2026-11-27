<?php

namespace Tests\Feature;

use App\Mail\MerchantApplicationStatusMail;
use App\Mail\ReturnRequestUpdatedMail;
use App\Models\MerchantApplication;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OnboardingAndReturnsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_track_order_with_email_view_invoice_and_reject_mismatched_email(): void
    {
        $product = Product::factory()->create(['name' => 'Koki Teak Chair', 'price' => 100.00, 'stock' => 4]);

        $this->post(route('cart.add', $product), ['quantity' => 1]);
        $this->post(route('checkout.store'), [
            'customer_name' => 'Guest Tracker',
            'customer_email' => 'tracker@example.com',
            'customer_phone' => '+855 12 345 678',
            'shipping_address' => '142 Street 51',
            'shipping_city' => 'Phnom Penh',
            'shipping_postal_code' => '120102',
            'shipping_country' => 'Cambodia',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_COD,
        ])->assertRedirect();

        $order = Order::where('customer_email', 'tracker@example.com')->firstOrFail();

        // Simulate expired session / fresh device.
        $this->flushSession();

        // Untracked session cannot open invoice or cancel directly.
        $this->get(route('orders.track.invoice', $order))->assertForbidden();

        // Wrong email rejected.
        $this->from(route('orders.track'))
            ->post(route('orders.track.lookup'), [
                'order_number' => $order->order_number,
                'email' => 'wrong@example.com',
            ])
            ->assertRedirect(route('orders.track'))
            ->assertSessionHasErrors('order_number');

        // Matching order number + email unlocks status view & invoice.
        $this->post(route('orders.track.lookup'), [
            'order_number' => strtolower($order->order_number),
            'email' => 'TRACKER@example.com',
        ])->assertRedirect(route('orders.track'));

        $this->get(route('orders.track'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Koki Teak Chair');

        $this->get(route('orders.track.invoice', $order))
            ->assertOk()
            ->assertSee($order->order_number);

        // Guest can cancel pending tracked order.
        $this->post(route('orders.track.cancel', $order))
            ->assertRedirect(route('orders.track'));

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_customer_can_apply_to_sell_on_furnish_and_admin_can_approve_or_reject(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $applicant = User::factory()->create(['email' => 'artisan@example.com']);
        $rejectedUser = User::factory()->create(['email' => 'rejected@example.com']);

        // Unverified customer cannot submit until verified.
        $unverified = User::factory()->unverified()->create();
        $this->actingAs($unverified)
            ->post(route('sell.store'), [
                'shop_name' => 'Unverified Studio',
                'phone' => '+855 23 111 222',
                'address_line' => '1 Street 10',
                'city' => 'Phnom Penh',
                'country' => 'Cambodia',
                'pitch' => 'Solid timber craftsmanship built by hand.',
            ])
            ->assertRedirect(route('verification.notice'));

        // Customer cannot access Admin applications panel.
        $this->actingAs($applicant)->get(route('admin.applications.index'))->assertForbidden();

        // Applicant submits Sell on Furnish form.
        $this->actingAs($applicant)
            ->post(route('sell.store'), [
                'shop_name' => 'Tonle Woodcraft Studio',
                'phone' => '+855 23 888 999',
                'address_line' => '88 Sisowath Quay',
                'city' => 'Phnom Penh',
                'country' => 'Cambodia',
                'opening_hours' => 'Mon-Sat, 9 AM - 6 PM',
                'delivery_zones' => 'Phnom Penh & Kampong Cham',
                'pickup_enabled' => '1',
                'pitch' => 'Handcrafted Khmer teak dining tables and rattan lounge seating.',
            ])
            ->assertRedirect(route('sell.index'));

        $application = MerchantApplication::where('user_id', $applicant->id)->firstOrFail();
        $this->assertSame(MerchantApplication::STATUS_PENDING, $application->status);

        // Admin approves application -> user becomes shop_owner with verified Shop.
        $this->actingAs($admin)
            ->patch(route('admin.applications.approve', $application), [
                'reviewer_notes' => 'Welcome aboard Furnish!',
            ])
            ->assertRedirect();

        $this->assertSame(MerchantApplication::STATUS_APPROVED, $application->fresh()->status);
        $this->assertSame(User::ROLE_SHOP_OWNER, $applicant->fresh()->role);
        $this->assertDatabaseHas('shops', [
            'user_id' => $applicant->id,
            'name' => 'Tonle Woodcraft Studio',
            'city' => 'Phnom Penh',
            'is_verified' => true,
            'is_active' => true,
        ]);

        Mail::assertQueued(MerchantApplicationStatusMail::class, fn (MerchantApplicationStatusMail $m) => $m->hasTo('artisan@example.com') && $m->application->status === MerchantApplication::STATUS_APPROVED);

        // Admin rejects another application with required feedback.
        $rejectedApp = MerchantApplication::create([
            'user_id' => $rejectedUser->id,
            'shop_name' => 'Incomplete Shop',
            'phone' => '555-0000',
            'address_line' => '12 Main St',
            'city' => 'Siem Reap',
            'country' => 'Cambodia',
            'pitch' => 'Furniture workshops looking to expand sales.',
            'status' => MerchantApplication::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.applications.reject', $rejectedApp), [
                'reviewer_notes' => 'Please add verified business registration photos.',
            ])
            ->assertRedirect();

        $this->assertSame(MerchantApplication::STATUS_REJECTED, $rejectedApp->fresh()->status);
        $this->assertSame(User::ROLE_CUSTOMER, $rejectedUser->fresh()->role);
        Mail::assertQueued(MerchantApplicationStatusMail::class, fn (MerchantApplicationStatusMail $m) => $m->hasTo('rejected@example.com') && $m->application->status === MerchantApplication::STATUS_REJECTED);
    }

    public function test_buyer_can_request_return_after_delivery_and_shop_owners_resolve_with_isolation(): void
    {
        Mail::fake();

        $shopA = Shop::factory()->create(['name' => 'Phnom Penh Craft', 'email' => 'ppa@example.com', 'city' => 'Phnom Penh']);
        $shopB = Shop::factory()->create(['name' => 'Kampong Cham Goods', 'email' => 'kcb@example.com', 'city' => 'Kampong Cham']);

        $productA = Product::factory()->create(['shop_id' => $shopA->id, 'name' => 'Oak Sideboard', 'price' => 250.00, 'stock' => 4]);
        $buyer = User::factory()->create(['email' => 'returnbuyer@example.com']);

        $this->actingAs($buyer)->post(route('cart.add', $productA), ['quantity' => 1]);
        $this->actingAs($buyer)->post(route('checkout.store'), [
            'customer_name' => 'Return Buyer',
            'customer_email' => 'returnbuyer@example.com',
            'customer_phone' => '+855 12 222 333',
            'shipping_address' => '100 Street 63',
            'shipping_city' => 'Phnom Penh',
            'shipping_postal_code' => '120102',
            'shipping_country' => 'Cambodia',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_CARD,
        ])->assertRedirect();

        $order = Order::with('shopOrders')->where('customer_email', 'returnbuyer@example.com')->firstOrFail();

        // Cannot submit return while order is still processing (not yet delivered).
        $this->actingAs($buyer)
            ->post(route('orders.returns.store', $order), [
                'reason' => ReturnRequest::REASON_DAMAGED,
                'details' => 'Arrived with scratched corner on sideboard top.',
            ])
            ->assertSessionHasErrors();

        // Studio marks delivered -> return submission succeeds & alerts Shop A.
        $this->actingAs($shopA->owner)->patch(route('shop.orders.update-status', $order), [
            'status' => Order::STATUS_DELIVERED,
        ])->assertRedirect();

        $this->actingAs($buyer)
            ->post(route('orders.returns.store', $order), [
                'reason' => ReturnRequest::REASON_DAMAGED,
                'shop_order_id' => $order->shopOrders->first()->id,
                'details' => 'Arrived with scratched corner on the walnut top.',
            ])
            ->assertRedirect(route('orders.show', $order));

        $returnRequest = ReturnRequest::where('order_id', $order->id)->firstOrFail();
        $this->assertSame($shopA->id, $returnRequest->shop_id);
        Mail::assertQueued(ReturnRequestUpdatedMail::class, fn (ReturnRequestUpdatedMail $m) => $m->hasTo('ppa@example.com') && $m->forMerchant);

        // Shop B cannot view or resolve Shop A's return request.
        $this->actingAs($shopB->owner)
            ->get(route('shop.returns.index'))
            ->assertOk()
            ->assertDontSee($order->order_number);
        $this->actingAs($shopB->owner)
            ->patch(route('shop.returns.resolve', $returnRequest), [
                'status' => ReturnRequest::STATUS_REJECTED,
            ])
            ->assertForbidden();

        // Shop A marks refunded -> payment status becomes refunded & buyer notified.
        $this->actingAs($shopA->owner)
            ->patch(route('shop.returns.resolve', $returnRequest), [
                'status' => ReturnRequest::STATUS_REFUNDED,
                'resolution_notes' => 'Courier collected damaged unit; refund issued.',
            ])
            ->assertRedirect();

        $this->assertSame(ReturnRequest::STATUS_REFUNDED, $returnRequest->fresh()->status);
        $this->assertSame(Order::PAYMENT_REFUNDED, $order->fresh()->payment_status);
        Mail::assertQueued(ReturnRequestUpdatedMail::class, fn (ReturnRequestUpdatedMail $m) => $m->hasTo('returnbuyer@example.com') && ! $m->forMerchant);
    }
}
