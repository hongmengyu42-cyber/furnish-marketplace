<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionDeploymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_health_endpoint_reports_dependency_checks(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.database', 'ok')
            ->assertJsonPath('checks.cache', 'ok')
            ->assertJsonPath('checks.storage', 'ok');
    }

    public function test_trusted_proxy_https_forwarding_enables_hsts_header(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('/api/health');

        $response->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_app_health_artisan_command_succeeds(): void
    {
        $this->artisan('app:health', ['--json' => true])
            ->assertExitCode(0);
    }

    public function test_prune_abandoned_orders_restores_stock_only_for_stale_pending_card_orders(): void
    {
        $shop = Shop::factory()->create();
        $category = Category::create(['name' => 'Dining', 'slug' => 'dining-prune']);
        $table = Product::factory()->create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'price' => 300.00,
            'stock' => 4,
        ]);

        $staleCard = Order::create([
            'order_number' => 'ORD-STALE-CARD',
            'customer_name' => 'Stale Buyer',
            'customer_email' => 'stale@example.com',
            'customer_phone' => '012345678',
            'shipping_address' => 'Street 1',
            'shipping_city' => 'Phnom Penh',
            'shipping_postal_code' => '120102',
            'shipping_country' => 'Cambodia',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_CARD,
            'payment_status' => Order::PAYMENT_PENDING,
            'status' => Order::STATUS_PENDING,
            'subtotal' => 300.00,
            'shipping_cost' => 0.00,
            'tax_amount' => 0.00,
            'total' => 300.00,
        ]);
        $staleCard->items()->create([
            'product_id' => $table->id,
            'shop_id' => $shop->id,
            'product_name' => $table->name,
            'unit_price' => 300.00,
            'quantity' => 2,
            'line_total' => 600.00,
        ]);
        $staleCard->forceFill(['created_at' => now()->subHours(30)])->saveQuietly();

        $staleCod = Order::create([
            'order_number' => 'ORD-STALE-COD',
            'customer_name' => 'COD Buyer',
            'customer_email' => 'cod@example.com',
            'customer_phone' => '012345679',
            'shipping_address' => 'Street 2',
            'shipping_city' => 'Phnom Penh',
            'shipping_postal_code' => '120102',
            'shipping_country' => 'Cambodia',
            'shipping_method' => Order::SHIPPING_STANDARD,
            'payment_method' => Order::PAYMENT_METHOD_COD,
            'payment_status' => Order::PAYMENT_PENDING,
            'status' => Order::STATUS_PENDING,
            'subtotal' => 300.00,
            'shipping_cost' => 0.00,
            'tax_amount' => 0.00,
            'total' => 300.00,
        ]);
        $staleCod->forceFill(['created_at' => now()->subHours(30)])->saveQuietly();

        $this->artisan('orders:prune-abandoned', ['--hours' => 24, '--dry-run' => true])->assertExitCode(0);
        $this->assertSame(Order::STATUS_PENDING, $staleCard->fresh()->status);

        $this->artisan('orders:prune-abandoned', ['--hours' => 24])->assertExitCode(0);

        $staleCard->refresh();
        $staleCod->refresh();

        $this->assertSame(Order::STATUS_CANCELLED, $staleCard->status);
        $this->assertSame(Order::PAYMENT_FAILED, $staleCard->payment_status);
        $this->assertSame(6, $table->fresh()->stock);
        $this->assertSame(Order::STATUS_PENDING, $staleCod->status);
    }
}
