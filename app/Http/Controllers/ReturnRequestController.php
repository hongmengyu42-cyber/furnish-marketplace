<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ReturnRequest;
use App\Services\OrderNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReturnRequestController extends Controller
{
    public function __construct(private OrderNotificationService $notifications) {}

    /**
     * Store a return/refund request from the order owner or verified guest tracking session.
     */
    public function store(Request $request, Order $order): RedirectResponse
    {
        $isTrackedGuest = $request->session()->get('tracked_order_number') === $order->order_number;
        $user = $request->user();
        $isAuthorizedUser = $user && ($user->isAdmin() || $order->user_id === $user->id);

        if (! $isAuthorizedUser && ! $isTrackedGuest) {
            abort(403);
        }

        $validated = $request->validate([
            'reason' => ['required', Rule::in(array_keys(ReturnRequest::REASONS))],
            'shop_order_id' => ['nullable', 'integer'],
            'details' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $order->loadMissing(['shopOrders.shop', 'items']);

        $targetShopOrder = null;
        if (! empty($validated['shop_order_id'])) {
            $targetShopOrder = $order->shopOrders->firstWhere('id', (int) $validated['shop_order_id']);
            if (! $targetShopOrder) {
                throw ValidationException::withMessages(['shop_order_id' => 'Selected studio fulfillment does not belong to this order.']);
            }
            if ($targetShopOrder->status !== Order::STATUS_DELIVERED) {
                throw ValidationException::withMessages(['shop_order_id' => 'Returns can only be requested after the studio marks items delivered.']);
            }
        } elseif ($order->shopOrders->isNotEmpty()) {
            $delivered = $order->shopOrders->where('status', Order::STATUS_DELIVERED);
            if ($delivered->isEmpty()) {
                throw ValidationException::withMessages(['reason' => 'Returns can only be requested after delivery is confirmed.']);
            }
            if ($order->shopOrders->count() > 1 && $delivered->count() > 1) {
                throw ValidationException::withMessages(['shop_order_id' => 'Please choose which studio fulfillment you want to return.']);
            }
            $targetShopOrder = $delivered->first();
        } elseif ($order->status !== Order::STATUS_DELIVERED) {
            throw ValidationException::withMessages(['reason' => 'Returns can only be requested once the order has been delivered.']);
        }

        $duplicateExists = ReturnRequest::query()
            ->where('order_id', $order->id)
            ->when(
                $targetShopOrder !== null,
                fn ($q) => $q->where('shop_order_id', $targetShopOrder->id),
                fn ($q) => $q->whereNull('shop_order_id')
            )
            ->whereIn('status', [ReturnRequest::STATUS_PENDING, ReturnRequest::STATUS_APPROVED])
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages(['reason' => 'An active return request already exists for this fulfillment.']);
        }

        $resolvedShopId = $targetShopOrder?->shop_id;
        if ($resolvedShopId === null) {
            $distinctItemShops = $order->items->pluck('shop_id')->filter()->unique()->values();
            if ($distinctItemShops->count() === 1) {
                $resolvedShopId = $distinctItemShops->first();
            }
        }

        $returnRequest = ReturnRequest::create([
            'order_id' => $order->id,
            'shop_order_id' => $targetShopOrder?->id,
            'shop_id' => $resolvedShopId,
            'user_id' => $user?->id ?? $order->user_id,
            'requester_email' => $order->customer_email,
            'reason' => $validated['reason'],
            'details' => $validated['details'],
            'status' => ReturnRequest::STATUS_PENDING,
        ]);

        $this->notifications->sendReturnSubmittedAlert($returnRequest);

        $redirectRoute = $request->routeIs('orders.track.*') ? 'orders.track' : 'orders.show';

        return redirect()
            ->route($redirectRoute, $redirectRoute === 'orders.show' ? $order : [])
            ->with('success', 'Your return request has been submitted for studio review.');
    }

    /**
     * List return/dispute requests in Shop Studio or Admin Console.
     */
    public function workspaceIndex(Request $request): View
    {
        $portal = $request->routeIs('admin.*') ? 'admin' : 'shop';
        $this->authorize($portal === 'admin' ? 'access-admin' : 'access-shop');

        $user = $request->user();
        $status = (string) $request->query('status', 'all');
        $shop = $user->isShopOwner() ? $user->shop : null;

        $query = ReturnRequest::query()
            ->with(['order', 'shopOrder', 'shop', 'user', 'resolver'])
            ->when(
                $portal === 'shop' && $user->isShopOwner(),
                fn ($q) => $shop ? $q->where('shop_id', $shop->id) : $q->whereRaw('1 = 0')
            )
            ->when(
                in_array($status, ReturnRequest::STATUSES, true),
                fn ($q) => $q->where('status', $status)
            );

        $returns = $query->latest()->paginate(15)->withQueryString();

        return view('returns.index', compact('returns', 'portal', 'status'));
    }

    /**
     * Approve, reject, or refund a return request with strict Shop Owner isolation.
     */
    public function resolve(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        $portal = $request->routeIs('admin.*') ? 'admin' : 'shop';
        $this->authorize($portal === 'admin' ? 'access-admin' : 'access-shop');

        $user = $request->user();
        if ($user->isShopOwner()) {
            $shop = $user->shop;
            if (! $shop || $returnRequest->shop_id !== $shop->id) {
                abort(403);
            }
        }

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    ReturnRequest::STATUS_APPROVED,
                    ReturnRequest::STATUS_REJECTED,
                    ReturnRequest::STATUS_REFUNDED,
                ]),
            ],
            'resolution_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($returnRequest, $validated, $user): void {
            $lockedReturn = ReturnRequest::with(['order.shopOrders'])
                ->where('id', $returnRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedReturn->update([
                'status' => $validated['status'],
                'resolution_notes' => $validated['resolution_notes'] ?? $lockedReturn->resolution_notes,
                'resolved_by' => $user->id,
                'resolved_at' => now(),
            ]);

            if ($validated['status'] === ReturnRequest::STATUS_REFUNDED && $lockedReturn->order) {
                if ($lockedReturn->order->shopOrders->count() <= 1 || $user->isAdmin()) {
                    $lockedReturn->order->update([
                        'payment_status' => Order::PAYMENT_REFUNDED,
                    ]);
                }
            }
        });

        $this->notifications->sendReturnResolvedNotice($returnRequest->fresh(['order', 'shopOrder', 'shop']));

        return back()->with('success', 'Return request updated and buyer notified.');
    }
}
