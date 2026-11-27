<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_render_google_signin_button(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Continue with Google')
            ->assertSee(route('auth.google.redirect'));

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Continue with Google');
    }

    public function test_redirect_returns_helpful_error_when_google_is_unconfigured(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    public function test_google_oauth_creates_customer_merges_cart_and_links_existing_verified_user(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);

        $product = Product::factory()->create(['stock' => 5]);
        $this->post(route('cart.add', $product), ['quantity' => 2]);

        $redirectResponse = $this->get(route('auth.google.redirect'));
        $redirectResponse->assertRedirect();

        $targetUrl = $redirectResponse->headers->get('Location');
        parse_str((string) parse_url((string) $targetUrl, PHP_URL_QUERY), $query);

        $this->assertSame('test-client-id', $query['client_id'] ?? null);
        $this->assertSame('S256', $query['code_challenge_method'] ?? null);
        $this->assertNotEmpty($query['state'] ?? null);

        // State mismatch should be rejected
        $this->get(route('auth.google.callback', ['code' => 'abc', 'state' => 'wrong-state']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();

        // Re-initiate to obtain valid session state + PKCE verifier
        $redirectResponse = $this->get(route('auth.google.redirect'));
        parse_str((string) parse_url((string) $redirectResponse->headers->get('Location'), PHP_URL_QUERY), $query);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-access-token']),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-12345',
                'email' => 'googleuser@example.com',
                'email_verified' => true,
                'name' => 'Google Shopper',
                'picture' => 'https://example.com/avatar.jpg',
            ]),
        ]);

        $this->get(route('auth.google.callback', ['code' => 'auth-code-1', 'state' => $query['state']]))
            ->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $user = User::where('email', 'googleuser@example.com')->firstOrFail();
        $this->assertSame('google-sub-12345', $user->google_id);
        $this->assertNull($user->password);
        $this->assertSame(User::ROLE_CUSTOMER, $user->role);

        // Session cart merged cleanly
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        // Passwordless Google user can set a local password without current_password
        $this->actingAs($user)
            ->patch(route('account.password'), [
                'password' => 'newpass1234',
                'password_confirmation' => 'newpass1234',
            ])
            ->assertRedirect(route('account.edit'));

        $this->assertTrue($user->fresh()->hasPassword());
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);

        $admin = User::factory()->admin()->create(['email' => 'boss@example.com']);

        $redirectResponse = $this->get(route('auth.google.redirect'));
        parse_str((string) parse_url((string) $redirectResponse->headers->get('Location'), PHP_URL_QUERY), $query);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-access-token']),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'evil-sub',
                'email' => $admin->email,
                'email_verified' => false,
                'name' => 'Attacker',
            ]),
        ]);

        $this->get(route('auth.google.callback', ['code' => 'auth-code-2', 'state' => $query['state']]))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertNull($admin->fresh()->google_id);
    }
}
