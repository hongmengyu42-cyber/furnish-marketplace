<?php

namespace App\Providers;

use App\Models\ContactMessage;
use App\Models\MerchantApplication;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Shop;
use App\Models\ShopOrder;
use App\Models\User;
use App\Services\CartService;
use App\Services\StoreMetricsService;
use App\Services\StoreSettingsService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Connection;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        if (! $this->app->runningUnitTests()) {
            DB::whenQueryingForLongerThan(500, function (Connection $connection): void {
                Log::warning('Slow SQL query threshold exceeded', [
                    'connection' => $connection->getName(),
                    'elapsed_ms' => round($connection->totalQueryDuration(), 2),
                ]);
            });
        }

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        Gate::define('access-admin', fn (User $user): bool => $user->isAdmin());
        Gate::define('access-shop', fn (User $user): bool => $user->canManageShop());

        View::composer(['layouts.partials.navbar', 'layouts.partials.sidebar'], function ($view): void {
            $view->with('cartCount', app(CartService::class)->count());
        });

        View::composer(['layouts.partials.footer', 'pages.contact', 'orders.invoice'], function ($view): void {
            $settings = app(StoreSettingsService::class);
            $shared = [
                'storeSettings' => $settings->all(),
                'footerSocialLinks' => $settings->socialLinks(),
            ];

            if ($view->getName() === 'pages.contact') {
                $shared['partnerShowrooms'] = Shop::publiclyVisible()
                    ->withCount('products')
                    ->orderBy('name')
                    ->take(3)
                    ->get();
            }

            $view->with($shared);
        });

        View::composer('layouts.partials.workspace-shell', function ($view): void {
            $user = Auth::user();
            $workspace = $view->getData()['workspace'] ?? ($user?->isAdmin() ? 'admin' : 'shop');
            $metrics = app(StoreMetricsService::class);
            $scopeToShop = $workspace === 'shop' && $user?->isShopOwner();
            $shop = $scopeToShop ? $user->shop : null;

            $pendingOrdersCount = $scopeToShop
                ? ($shop
                    ? Order::where('status', Order::STATUS_PENDING)
                        ->whereHas('items', fn ($q) => $q->where('shop_id', $shop->id))
                        ->count()
                    : 0)
                : Order::where('status', Order::STATUS_PENDING)->count();

            $pendingReturnsCount = $scopeToShop
                ? ($shop
                    ? ReturnRequest::where('shop_id', $shop->id)->where('status', ReturnRequest::STATUS_PENDING)->count()
                    : 0)
                : ReturnRequest::where('status', ReturnRequest::STATUS_PENDING)->count();

            $readyPayoutCount = $scopeToShop
                ? ($shop
                    ? ShopOrder::where('shop_id', $shop->id)->where('payout_status', ShopOrder::PAYOUT_READY)->count()
                    : 0)
                : ShopOrder::where('payout_status', ShopOrder::PAYOUT_READY)->count();

            $view->with([
                'navPendingOrdersCount' => $pendingOrdersCount,
                'navTrashedProductsCount' => Product::onlyTrashed()->count(),
                'navUnreadMessagesCount' => ContactMessage::where('is_read', false)->count(),
                'navLowStockCount' => $metrics->lowStockCount($shop, (bool) $scopeToShop),
                'navPendingShopsCount' => Shop::where('is_verified', false)->count(),
                'navPendingApplicationsCount' => MerchantApplication::where('status', MerchantApplication::STATUS_PENDING)->count(),
                'navPendingReturnsCount' => $pendingReturnsCount,
                'navReadyPayoutCount' => $readyPayoutCount,
            ]);
        });
    }
}
