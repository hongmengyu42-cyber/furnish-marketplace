<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShopOrder;

class OrderInventoryService
{
    /**
     * Cancel an entire order, cancelling all active shop fulfillments and restoring only uncancelled inventory.
     */
    public function cancelOrder(Order $lockedOrder, ?string $paymentStatusOverride = null): void
    {
        $lockedOrder->loadMissing(['shopOrders', 'items']);

        $resolvedPaymentStatus = $paymentStatusOverride
            ?? ($lockedOrder->payment_status === Order::PAYMENT_PAID
                ? Order::PAYMENT_REFUNDED
                : $lockedOrder->payment_status);

        if ($lockedOrder->status === Order::STATUS_CANCELLED) {
            if ($paymentStatusOverride !== null && $lockedOrder->payment_status !== $paymentStatusOverride) {
                $lockedOrder->update(['payment_status' => $paymentStatusOverride]);
            }

            return;
        }

        if ($lockedOrder->shopOrders->isNotEmpty()) {
            $activeShopOrders = $lockedOrder->shopOrders
                ->where('status', '!=', Order::STATUS_CANCELLED);
            $activeShopOrderIds = $activeShopOrders->pluck('id')->all();

            $itemsToRestore = $lockedOrder->items->filter(
                fn (OrderItem $item) => $item->shop_order_id === null || in_array($item->shop_order_id, $activeShopOrderIds, true)
            );

            $this->restoreItems($itemsToRestore);

            if (! empty($activeShopOrderIds)) {
                ShopOrder::whereIn('id', $activeShopOrderIds)->update([
                    'status' => Order::STATUS_CANCELLED,
                    'cancelled_at' => now(),
                ]);

                ShopOrder::whereIn('id', $activeShopOrderIds)
                    ->where('payout_status', '!=', ShopOrder::PAYOUT_PAID)
                    ->update(['payout_status' => ShopOrder::PAYOUT_CANCELLED]);
            }
        } else {
            $this->restoreItems($lockedOrder->items);
        }

        $lockedOrder->update([
            'status' => Order::STATUS_CANCELLED,
            'payment_status' => $resolvedPaymentStatus,
        ]);
    }

    /**
     * Cancel a single shop's fulfillment sub-order, restore its items only, and resync the parent order status.
     */
    public function cancelShopOrder(Order $lockedOrder, ShopOrder $lockedShopOrder): void
    {
        if ($lockedShopOrder->status === Order::STATUS_CANCELLED) {
            return;
        }

        $lockedShopOrder->loadMissing('items');
        $this->restoreItems($lockedShopOrder->items);

        $lockedShopOrder->update([
            'status' => Order::STATUS_CANCELLED,
            'payout_status' => $lockedShopOrder->payout_status === ShopOrder::PAYOUT_PAID
                ? ShopOrder::PAYOUT_PAID
                : ShopOrder::PAYOUT_CANCELLED,
            'cancelled_at' => now(),
        ]);

        $lockedOrder->syncStatusFromShopOrders();
    }

    /**
     * Restore stock counts for a set of order items.
     *
     * @param  iterable<int, OrderItem>  $items
     */
    public function restoreItems(iterable $items): void
    {
        foreach ($items as $item) {
            if ($item->variant_id) {
                ProductVariant::where('id', $item->variant_id)->increment('stock', $item->quantity);
            } elseif ($item->product_id && $item->variant_label === null) {
                Product::withTrashed()->where('id', $item->product_id)->increment('stock', $item->quantity);
            }
        }
    }
}
