<?php

namespace App\Services;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class StoreMetricsService
{
    /**
     * Aggregate commerce, catalog, inventory, and fulfillment metrics (global or scoped to a single Shop).
     *
     * @return array<string, mixed>
     */
    public function commerceOverview(?Shop $shop = null, bool $scopeToShop = false): array
    {
        if ($scopeToShop && $shop === null) {
            return [
                'totalRevenue' => 0.0,
                'paidRevenue' => 0.0,
                'avgOrderValue' => 0.0,
                'totalOrders' => 0,
                'pendingOrders' => 0,
                'processingOrders' => 0,
                'shippedOrders' => 0,
                'deliveredOrders' => 0,
                'totalProducts' => 0,
                'categoriesCount' => Category::count(),
                'outOfStockCount' => 0,
                'activeCouponsCount' => Coupon::where('is_active', true)->count(),
                'totalCouponUses' => (int) Coupon::sum('used_count'),
                'lowStockProducts' => collect(),
                'recentOrders' => collect(),
            ];
        }

        if ($scopeToShop && $shop !== null) {
            $shopOrdersBase = Order::query()
                ->whereHas('items', fn (Builder $q) => $q->where('shop_id', $shop->id));

            $nonCancelledItems = OrderItem::query()
                ->where('shop_id', $shop->id)
                ->whereHas('order', fn (Builder $q) => $q->where('status', '!=', Order::STATUS_CANCELLED))
                ->where(function (Builder $q): void {
                    $q->whereNull('shop_order_id')
                        ->orWhereHas('shopOrder', fn (Builder $so) => $so->where('status', '!=', Order::STATUS_CANCELLED));
                });

            $totalRevenue = (float) (clone $nonCancelledItems)->sum('line_total');
            $paidRevenue = (float) (clone $nonCancelledItems)
                ->whereHas('order', fn (Builder $q) => $q->where('payment_status', Order::PAYMENT_PAID))
                ->sum('line_total');

            $nonCancelledOrderCount = (clone $shopOrdersBase)
                ->where('status', '!=', Order::STATUS_CANCELLED)
                ->where(function (Builder $q) use ($shop): void {
                    $q->whereDoesntHave('shopOrders', fn (Builder $so) => $so->where('shop_id', $shop->id))
                        ->orWhereHas('shopOrders', fn (Builder $so) => $so
                            ->where('shop_id', $shop->id)
                            ->where('status', '!=', Order::STATUS_CANCELLED));
                })
                ->count();
            $avgOrderValue = $nonCancelledOrderCount > 0 ? round($totalRevenue / $nonCancelledOrderCount, 2) : 0.0;

            $shopOrderCounts = ShopOrder::query()
                ->where('shop_id', $shop->id)
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status');

            $legacyCounts = (clone $shopOrdersBase)
                ->whereDoesntHave('shopOrders', fn (Builder $so) => $so->where('shop_id', $shop->id))
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status');

            $statusCounts = collect(Order::STATUSES)->mapWithKeys(fn (string $st) => [
                $st => (int) ($shopOrderCounts[$st] ?? 0) + (int) ($legacyCounts[$st] ?? 0),
            ]);

            $recentOrders = (clone $shopOrdersBase)
                ->with(['shopOrders' => fn ($q) => $q->where('shop_id', $shop->id)])
                ->withCount(['items' => fn (Builder $q) => $q->where('shop_id', $shop->id)])
                ->latest()
                ->take(6)
                ->get();
        } else {
            $nonCancelledQuery = Order::where('status', '!=', Order::STATUS_CANCELLED);
            $totalRevenue = (float) (clone $nonCancelledQuery)->sum('total');
            $paidRevenue = (float) (clone $nonCancelledQuery)->where('payment_status', Order::PAYMENT_PAID)->sum('total');
            $nonCancelledOrdersCount = (clone $nonCancelledQuery)->count();
            $avgOrderValue = $nonCancelledOrdersCount > 0 ? round($totalRevenue / $nonCancelledOrdersCount, 2) : 0.0;

            $statusCounts = Order::query()
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status');

            $recentOrders = Order::withCount('items')
                ->latest()
                ->take(6)
                ->get();
        }

        $totalOrders = (int) $statusCounts->sum();
        $pendingOrders = (int) ($statusCounts[Order::STATUS_PENDING] ?? 0);
        $processingOrders = (int) ($statusCounts[Order::STATUS_PROCESSING] ?? 0);
        $shippedOrders = (int) ($statusCounts[Order::STATUS_SHIPPED] ?? 0);
        $deliveredOrders = (int) ($statusCounts[Order::STATUS_DELIVERED] ?? 0);

        $productsBase = Product::query()
            ->when($scopeToShop && $shop !== null, fn (Builder $q) => $q->where('shop_id', $shop->id));

        $totalProducts = (clone $productsBase)->count();
        $categoriesCount = Category::count();
        $outOfStockCount = (clone $productsBase)
            ->where(function (Builder $q): void {
                $q->where(function (Builder $noVar): void {
                    $noVar->whereDoesntHave('activeVariants')
                        ->where('stock', '<=', 0);
                })->orWhere(function (Builder $withVar): void {
                    $withVar->whereHas('activeVariants')
                        ->whereDoesntHave('activeVariants', fn ($v) => $v->where('stock', '>', 0));
                });
            })
            ->count();

        $activeCouponsCount = Coupon::where('is_active', true)->count();
        $totalCouponUses = (int) Coupon::sum('used_count');

        $lowStockProducts = $this->lowStockBaseQuery($shop, $scopeToShop)
            ->with(['category', 'activeVariants'])
            ->get()
            ->sortBy(fn (Product $p) => $p->hasActiveVariants()
                ? (int) $p->activeVariants->min('stock')
                : $p->stock)
            ->take(8)
            ->values();

        return compact(
            'totalRevenue',
            'paidRevenue',
            'avgOrderValue',
            'totalOrders',
            'pendingOrders',
            'processingOrders',
            'shippedOrders',
            'deliveredOrders',
            'totalProducts',
            'categoriesCount',
            'outOfStockCount',
            'activeCouponsCount',
            'totalCouponUses',
            'lowStockProducts',
            'recentOrders',
        );
    }

    /**
     * Aggregate platform governance, user-role counts, shop verification, and inquiry metrics for Admin Console.
     *
     * @return array<string, mixed>
     */
    public function platformOverview(): array
    {
        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) as count')
            ->groupBy('role')
            ->pluck('count', 'role');

        $adminCount = (int) ($roleCounts[User::ROLE_ADMIN] ?? 0);
        $shopOwnerCount = (int) ($roleCounts[User::ROLE_SHOP_OWNER] ?? 0);
        $totalCustomers = (int) ($roleCounts[User::ROLE_CUSTOMER] ?? 0);
        $totalUsers = $adminCount + $shopOwnerCount + $totalCustomers;

        $totalShopsCount = Shop::count();
        $verifiedShopsCount = Shop::where('is_verified', true)->where('is_active', true)->count();
        $pendingShopsCount = Shop::where('is_verified', false)->count();

        $trashedProductsCount = Product::onlyTrashed()->count();
        $subscriberCount = NewsletterSubscriber::active()->count();
        $unreadMessagesCount = ContactMessage::where('is_read', false)->count();
        $recentMessages = ContactMessage::latest()->take(6)->get();

        return compact(
            'adminCount',
            'shopOwnerCount',
            'totalCustomers',
            'totalUsers',
            'totalShopsCount',
            'verifiedShopsCount',
            'pendingShopsCount',
            'trashedProductsCount',
            'subscriberCount',
            'unreadMessagesCount',
            'recentMessages',
        );
    }

    /**
     * Count active products at or below the low-stock threshold (5 units).
     */
    public function lowStockCount(?Shop $shop = null, bool $scopeToShop = false): int
    {
        if ($scopeToShop && $shop === null) {
            return 0;
        }

        return $this->lowStockBaseQuery($shop, $scopeToShop)->count();
    }

    private function lowStockBaseQuery(?Shop $shop = null, bool $scopeToShop = false): Builder
    {
        return Product::query()
            ->when($scopeToShop && $shop !== null, fn (Builder $q) => $q->where('shop_id', $shop->id))
            ->where(function (Builder $q): void {
                $q->where(function (Builder $noVar): void {
                    $noVar->whereDoesntHave('activeVariants')
                        ->where('stock', '<=', 5);
                })->orWhereHas('activeVariants', fn ($v) => $v->where('stock', '<=', 5));
            });
    }
}
