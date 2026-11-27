<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ShopOrder;
use App\Services\OrderInventoryService;
use App\Services\OrderNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private OrderInventoryService $inventory,
        private OrderNotificationService $notifications,
    ) {}

    /**
     * Display order history (all orders for Admins, studio-scoped orders for Shop Owners, own orders for customers).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $portal = $this->resolvePortal($request);

        if ($user->isAdmin()) {
            $query = Order::query()->with(['user', 'shopOrders'])->withCount('items');
        } elseif ($user->isShopOwner()) {
            $shop = $user->shop;
            $query = $shop
                ? Order::query()
                    ->with(['user', 'shopOrders' => fn ($q) => $q->where('shop_id', $shop->id)])
                    ->where(function ($q) use ($shop): void {
                        $q->whereHas('shopOrders', fn ($so) => $so->where('shop_id', $shop->id))
                            ->orWhereHas('items', fn ($i) => $i->where('shop_id', $shop->id));
                    })
                    ->withCount(['items' => fn ($q) => $q->where('shop_id', $shop->id)])
                : Order::query()->whereRaw('1 = 0');
        } else {
            $query = $user->orders()->with('shopOrders')->withCount('items');
        }

        $orders = $query->latest()->paginate(15);

        return view('orders.index', compact('orders', 'portal'));
    }

    /**
     * Display the specified order details.
     */
    public function show(Request $request, Order $order): View
    {
        $this->authorize('view', $order);

        $portal = $this->resolvePortal($request);
        $order->load(['items.shop', 'shopOrders.items', 'shopOrders.shop', 'pickupShop', 'returnRequests.shopOrder']);

        $shopScopeId = $portal === 'shop' && $request->user()?->isShopOwner()
            ? $request->user()->shop?->id
            : null;

        $visibleShopOrders = $shopScopeId !== null
            ? $order->shopOrders->where('shop_id', $shopScopeId)->values()
            : $order->shopOrders;

        $visibleItems = $shopScopeId !== null
            ? $order->items->where('shop_id', $shopScopeId)->values()
            : $order->items;

        return view('orders.show', compact('order', 'portal', 'shopScopeId', 'visibleShopOrders', 'visibleItems'));
    }

    /**
     * Display a printable invoice for the specified order.
     */
    public function invoice(Order $order): View
    {
        $this->authorize('view', $order);

        $order->load(['items.shop', 'shopOrders.items', 'shopOrders.shop', 'pickupShop']);

        return view('orders.invoice', compact('order'));
    }

    /**
     * Cancel an order (or the signed-in Shop Owner's portion of a multi-shop order) and restore inventory atomically.
     */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('cancel', $order);

        $user = $request->user();
        $cancelledStudioOnly = false;
        $notificationTargetId = null;
        $previousStatus = '';

        DB::transaction(function () use ($order, $user, &$cancelledStudioOnly, &$notificationTargetId, &$previousStatus): void {
            $lockedOrder = Order::with(['shopOrders.items', 'items'])
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($user && $user->isShopOwner() && $user->shop) {
                $ownShopOrder = $lockedOrder->shopOrders->firstWhere('shop_id', $user->shop->id);
                if ($ownShopOrder && $lockedOrder->shopOrders->count() > 1) {
                    $previousStatus = $ownShopOrder->status;
                    $notificationTargetId = $ownShopOrder->id;
                    $this->inventory->cancelShopOrder($lockedOrder, $ownShopOrder);
                    $cancelledStudioOnly = true;

                    return;
                }
            }

            $previousStatus = $lockedOrder->status;
            $this->inventory->cancelOrder($lockedOrder);
        });

        $freshOrder = $order->fresh(['items', 'shopOrders.items', 'shopOrders.shop']);
        if ($freshOrder) {
            $shopOrderModel = $notificationTargetId ? $freshOrder->shopOrders->firstWhere('id', $notificationTargetId) : null;
            $this->notifications->sendCustomerStatusUpdate($freshOrder, $shopOrderModel, $previousStatus);
        }

        $message = $cancelledStudioOnly
            ? 'Your studio items were cancelled and restocked.'
            : 'Order cancelled and inventory restored.';

        return redirect()->route($this->showRouteName($request), $order)->with('success', $message);
    }

    /**
     * Update order or per-shop fulfillment and payment status (Shop Owner or Admin).
     */
    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);

        $validated = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
            'payment_status' => ['nullable', Rule::in(Order::PAYMENT_STATUSES)],
            'shop_order_id' => ['nullable', 'integer'],
            'carrier' => ['nullable', 'string', 'max:80'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
        ]);

        $user = $request->user();
        $notificationTargetId = null;
        $previousStatus = '';
        $shouldNotifyCustomer = false;

        DB::transaction(function () use ($order, $validated, $user, &$notificationTargetId, &$previousStatus, &$shouldNotifyCustomer): void {
            $lockedOrder = Order::with(['shopOrders.items', 'items'])
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($user && $user->isShopOwner()) {
                $shop = $user->shop;
                if (! $shop) {
                    abort(403);
                }

                if ($lockedOrder->shopOrders->isNotEmpty()) {
                    $ownShopOrder = $lockedOrder->shopOrders->firstWhere('shop_id', $shop->id);
                    if (! $ownShopOrder) {
                        abort(403);
                    }

                    $previousStatus = $ownShopOrder->status;
                    $notificationTargetId = $ownShopOrder->id;
                    $shouldNotifyCustomer = $previousStatus !== $validated['status'];

                    $this->applyShopOrderUpdate($lockedOrder, $ownShopOrder, $validated);

                    if ($lockedOrder->shopOrders->count() === 1 && ! empty($validated['payment_status'])) {
                        $lockedOrder->update(['payment_status' => $validated['payment_status']]);
                    }

                    $lockedOrder->syncStatusFromShopOrders();
                    $this->syncShopOrdersPayoutStatus($lockedOrder);

                    return;
                }

                // Legacy synthetic orders created without shop_orders rows: forbid cross-shop mutation.
                if ($lockedOrder->items->contains(fn ($item) => $item->shop_id !== $shop->id)) {
                    abort(403);
                }

                $previousStatus = $lockedOrder->status;
                $shouldNotifyCustomer = $previousStatus !== $validated['status'];

                if ($validated['status'] === Order::STATUS_CANCELLED) {
                    $this->inventory->cancelOrder($lockedOrder, $validated['payment_status'] ?? null);
                } else {
                    $lockedOrder->update([
                        'status' => $validated['status'],
                        'payment_status' => $validated['payment_status'] ?? $lockedOrder->payment_status,
                    ]);
                }

                return;
            }

            // System Admin updating either one specific studio fulfillment or the full order.
            if (! empty($validated['shop_order_id'])) {
                $targetShopOrder = $lockedOrder->shopOrders->firstWhere('id', (int) $validated['shop_order_id']);
                if (! $targetShopOrder) {
                    abort(404);
                }

                $previousStatus = $targetShopOrder->status;
                $notificationTargetId = $targetShopOrder->id;
                $shouldNotifyCustomer = $previousStatus !== $validated['status'];

                $this->applyShopOrderUpdate($lockedOrder, $targetShopOrder, $validated);

                if (! empty($validated['payment_status'])) {
                    $lockedOrder->update(['payment_status' => $validated['payment_status']]);
                }

                $lockedOrder->syncStatusFromShopOrders();
                $this->syncShopOrdersPayoutStatus($lockedOrder);

                return;
            }

            $previousStatus = $lockedOrder->status;
            $shouldNotifyCustomer = $previousStatus !== $validated['status'];

            if ($validated['status'] === Order::STATUS_CANCELLED) {
                $this->inventory->cancelOrder($lockedOrder, $validated['payment_status'] ?? null);

                return;
            }

            if ($lockedOrder->shopOrders->isNotEmpty()) {
                $fulfilledAt = in_array($validated['status'], [Order::STATUS_SHIPPED, Order::STATUS_DELIVERED], true)
                    ? now()
                    : null;

                foreach ($lockedOrder->shopOrders as $shopOrder) {
                    if ($shopOrder->status === Order::STATUS_CANCELLED) {
                        continue;
                    }

                    $shopOrder->update([
                        'status' => $validated['status'],
                        'carrier' => $validated['carrier'] ?? $shopOrder->carrier,
                        'tracking_number' => $validated['tracking_number'] ?? $shopOrder->tracking_number,
                        'fulfilled_at' => $shopOrder->fulfilled_at ?? $fulfilledAt,
                    ]);
                }
            }

            $lockedOrder->update([
                'status' => $validated['status'],
                'payment_status' => $validated['payment_status'] ?? $lockedOrder->payment_status,
            ]);

            $this->syncShopOrdersPayoutStatus($lockedOrder);
        });

        if ($shouldNotifyCustomer) {
            $freshOrder = $order->fresh(['items', 'shopOrders.items', 'shopOrders.shop']);
            if ($freshOrder) {
                $shopOrderModel = $notificationTargetId ? $freshOrder->shopOrders->firstWhere('id', $notificationTargetId) : null;
                $this->notifications->sendCustomerStatusUpdate($freshOrder, $shopOrderModel, $previousStatus);
            }
        }

        return redirect()->route($this->showRouteName($request), $order)->with('success', 'Order status updated.');
    }

    /**
     * Apply a status/tracking update to a single ShopOrder row atomically.
     *
     * @param  array<string, mixed>  $validated
     */
    private function applyShopOrderUpdate(Order $lockedOrder, ShopOrder $shopOrder, array $validated): void
    {
        if ($validated['status'] === Order::STATUS_CANCELLED) {
            $this->inventory->cancelShopOrder($lockedOrder, $shopOrder);

            return;
        }

        $fulfilledAt = in_array($validated['status'], [Order::STATUS_SHIPPED, Order::STATUS_DELIVERED], true)
            ? ($shopOrder->fulfilled_at ?? now())
            : $shopOrder->fulfilled_at;

        $shopOrder->update([
            'status' => $validated['status'],
            'carrier' => array_key_exists('carrier', $validated) ? $validated['carrier'] : $shopOrder->carrier,
            'tracking_number' => array_key_exists('tracking_number', $validated) ? $validated['tracking_number'] : $shopOrder->tracking_number,
            'fulfilled_at' => $fulfilledAt,
        ]);
    }

    private function syncShopOrdersPayoutStatus(Order $lockedOrder): void
    {
        $lockedOrder->refresh();
        foreach ($lockedOrder->shopOrders()->get() as $shopOrder) {
            $nextPayoutStatus = ShopOrder::resolvePayoutStatus($lockedOrder, $shopOrder->status, $shopOrder->payout_status);
            if ($nextPayoutStatus !== $shopOrder->payout_status) {
                $shopOrder->update(['payout_status' => $nextPayoutStatus]);
            }
        }
    }

    private function resolvePortal(Request $request): string
    {
        if ($request->routeIs('admin.*')) {
            $this->authorize('access-admin');

            return 'admin';
        }

        if ($request->routeIs('shop.*')) {
            $this->authorize('access-shop');

            return 'shop';
        }

        $user = $request->user();
        if ($user && $user->canManageShop()) {
            return $user->isAdmin() ? 'admin' : 'shop';
        }

        return 'customer';
    }

    private function showRouteName(Request $request): string
    {
        if ($request->routeIs('admin.*')) {
            return 'admin.orders.show';
        }

        if ($request->routeIs('shop.*')) {
            return 'shop.orders.show';
        }

        return 'orders.show';
    }
}
