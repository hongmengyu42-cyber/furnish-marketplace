<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderInventoryService;
use App\Services\OrderNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    /**
     * Show the public order lookup form and currently verified tracked order (if any).
     */
    public function show(Request $request): View
    {
        $trackedOrder = null;
        $trackedNumber = $request->session()->get('tracked_order_number');

        if (is_string($trackedNumber) && $trackedNumber !== '') {
            $trackedOrder = Order::with([
                'items.shop',
                'shopOrders.items',
                'shopOrders.shop',
                'pickupShop',
                'returnRequests.shopOrder',
            ])->where('order_number', $trackedNumber)->first();
        }

        $prefillOrderNumber = old('order_number', (string) $request->query('order', ''));

        return view('orders.track', compact('trackedOrder', 'prefillOrderNumber'));
    }

    /**
     * Verify an order number + email pair and store verified tracking state in session.
     */
    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $orderNumber = mb_strtolower(trim($validated['order_number']));
        $email = mb_strtolower(trim($validated['email']));

        $order = Order::query()
            ->whereRaw('LOWER(order_number) = ?', [$orderNumber])
            ->whereRaw('LOWER(customer_email) = ?', [$email])
            ->first();

        if (! $order) {
            $request->session()->forget('tracked_order_number');

            return back()
                ->withInput()
                ->withErrors([
                    'order_number' => 'No order matched that order number and email address.',
                ]);
        }

        $request->session()->put('tracked_order_number', $order->order_number);

        return redirect()->route('orders.track')->with('success', "Showing live status for {$order->order_number}.");
    }

    /**
     * Clear the tracked order from session to look up another order.
     */
    public function forget(Request $request): RedirectResponse
    {
        $request->session()->forget('tracked_order_number');

        return redirect()->route('orders.track');
    }

    /**
     * Allow a verified guest or authorized user to view/print the order invoice.
     */
    public function invoice(Request $request, Order $order): View
    {
        if (! $this->canAccessTrackedOrder($request, $order)) {
            abort(403);
        }

        $order->load(['items.shop', 'shopOrders.items', 'shopOrders.shop', 'pickupShop']);

        return view('orders.invoice', compact('order'));
    }

    /**
     * Allow a verified guest to cancel their still-pending order and restore inventory atomically.
     */
    public function cancel(
        Request $request,
        Order $order,
        OrderInventoryService $inventory,
        OrderNotificationService $notifications,
    ): RedirectResponse {
        if (! $this->canAccessTrackedOrder($request, $order)) {
            abort(403);
        }

        if ($order->status !== Order::STATUS_PENDING) {
            return redirect()->route('orders.track')->with('error', 'Only pending orders can be cancelled.');
        }

        $previousStatus = $order->status;

        DB::transaction(function () use ($order, $inventory): void {
            $lockedOrder = Order::with(['shopOrders.items', 'items'])
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== Order::STATUS_PENDING) {
                return;
            }

            $inventory->cancelOrder($lockedOrder);
        });

        $freshOrder = $order->fresh(['items', 'shopOrders.items', 'shopOrders.shop']);
        if ($freshOrder) {
            $notifications->sendCustomerStatusUpdate($freshOrder, null, $previousStatus);
        }

        return redirect()->route('orders.track')->with('success', 'Order cancelled and inventory restored.');
    }

    private function canAccessTrackedOrder(Request $request, Order $order): bool
    {
        if ($request->user() && $request->user()->can('view', $order)) {
            return true;
        }

        if ($request->session()->get('tracked_order_number') === $order->order_number) {
            return true;
        }

        return $request->user() === null
            && $order->user_id === null
            && $request->session()->get('last_order_number') === $order->order_number;
    }
}
