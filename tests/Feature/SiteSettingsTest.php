<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\StoreSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_access_and_update_footer_settings(): void
    {
        $customer = User::factory()->create();
        $owner = User::factory()->shopOwner()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($customer)->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($owner)->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($owner)->patch(route('admin.settings.update'), [
            'footer_headline' => 'Hacked',
        ])->assertForbidden();

        $this->actingAs($admin)->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Footer &amp; Contact Settings', false);

        $this->actingAs($admin)->patch(route('admin.settings.update'), [
            'footer_headline' => 'Heirloom pieces made to stay.',
            'footer_email_label' => 'Concierge',
            'footer_copyright' => 'Furnish Studio LLC. All rights reserved.',
            'footer_show_newsletter' => '1',
            'store_email' => 'concierge@furnish.test',
            'store_phone' => '+1 555-234-5678',
            'store_address' => '742 Oak Studio Way, Portland',
            'social_facebook_url' => '',
            'social_twitter_url' => '',
            'social_instagram_url' => 'https://instagram.com/furnishstudio',
            'social_linkedin_url' => '',
        ])->assertRedirect(route('admin.settings.edit'));

        // Verify storefront footer reflects new settings and hides unconfigured social icons
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Heirloom pieces made to stay.')
            ->assertSee('concierge@furnish.test')
            ->assertSee('Furnish Studio LLC. All rights reserved.')
            ->assertSee('https://instagram.com/furnishstudio')
            ->assertSee('Furnish on Instagram')
            ->assertDontSee('Furnish on Facebook')
            ->assertDontSee('Info@example.com');

        // Verify Contact page stays in sync
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('concierge@furnish.test')
            ->assertSee('+1 555-234-5678')
            ->assertSee('742 Oak Studio Way, Portland');

        // Verify Invoice stays in sync
        $order = Order::create([
            'order_number' => 'ORD-SET-1',
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '555-0001',
            'shipping_address' => '12 Pine St',
            'shipping_city' => 'Austin',
            'shipping_postal_code' => '78701',
            'shipping_country' => 'US',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_COD,
            'payment_status' => Order::PAYMENT_PENDING,
            'status' => Order::STATUS_PENDING,
            'subtotal' => 100,
            'shipping_cost' => 0,
            'tax_amount' => 8,
            'total' => 108,
        ]);

        $this->actingAs($customer)
            ->get(route('orders.invoice', $order))
            ->assertOk()
            ->assertSee('concierge@furnish.test')
            ->assertSee('742 Oak Studio Way, Portland');
    }

    public function test_admin_can_update_about_us_page_and_public_pages_contain_no_placeholder_filler(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->shopOwner()->create();

        $this->actingAs($owner)->get(route('admin.settings.about.edit'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.settings.about.edit'))
            ->assertOk()
            ->assertSee('About Us Page Content');

        $this->actingAs($admin)->patch(route('admin.settings.about.update'), [
            'about_hero_title' => 'Our Artisan Story',
            'about_hero_subtitle' => 'Handcrafted timber pieces across partner ateliers.',
            'about_mission_heading' => 'Craft Without Shortcuts',
            'about_mission_body_1' => 'Paragraph one about durable oak craft.',
            'about_mission_body_2' => 'Paragraph two about local partner showrooms.',
        ])->assertRedirect(route('admin.settings.about.edit'));

        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Our Artisan Story')
            ->assertSee('Craft Without Shortcuts')
            ->assertSee('Paragraph one about durable oak craft.')
            ->assertDontSee('Lorem ipsum');

        foreach (['home', 'about', 'testimonials', 'contact', 'shops.index'] as $routeName) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertDontSee('Lorem ipsum')
                ->assertDontSee('John Deo')
                ->assertDontSee('Ria Dong')
                ->assertDontSee('Company Name')
                ->assertDontSee("assets/')");
        }
    }

    public function test_admin_cannot_store_javascript_uri_in_social_links(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->patch(route('admin.settings.update'), [
                'footer_headline' => 'Valid Headline',
                'footer_email_label' => 'Support',
                'footer_copyright' => 'Furnish.',
                'store_email' => 'support@furnish.com',
                'social_instagram_url' => 'javascript:alert(1)',
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasErrors('social_instagram_url');

        $this->assertEmpty(app(StoreSettingsService::class)->socialLinks());
    }
}
