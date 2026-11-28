<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DarkModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_includes_fouc_safe_color_scheme_meta_and_navbar_toggle(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('<meta name="color-scheme" content="light dark" />', false)
            ->assertSee('assets/css/theme.css', false)
            ->assertSee('assets/js/theme-toggle.js', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('navbar-action-btn', false)
            ->assertSee('Switch to dark theme')
            ->assertSee('Switch to light theme')
            ->assertDontSee('navbar navbar-expand-lg bg-white', false);
    }

    public function test_account_settings_page_includes_tri_state_appearance_controls(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('Appearance Theme')
            ->assertSee('name="appearance_scheme"', false)
            ->assertSee('value="system"', false)
            ->assertSee('value="light"', false)
            ->assertSee('value="dark"', false);
    }

    public function test_mobile_navbar_moves_guest_auth_links_to_drawer_on_xs_and_sets_aria_current(): void
    {
        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('d-none d-sm-inline-flex', false)
            ->assertSee('d-sm-none', false)
            ->assertSee('aria-current="page" href="'.route('products.index').'"', false)
            ->assertDontSee('aria-current="page" href="'.route('home').'"', false);
    }
}
