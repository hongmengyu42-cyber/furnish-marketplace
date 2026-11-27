<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /**
     * Determine whether the user can view the orders listing.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view a specific order.
     */
    public function view(?User $user, Order $order): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isAdmin() || $order->user_id === $user->id) {
            return true;
        }

        if ($user->isShopOwner()) {
            $shop = $user->shop;

            return $shop !== null && $order->items()->where('shop_id', $shop->id)->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can update an order's fulfillment or payment status.
     */
    public function update(User $user, Order $order): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isShopOwner()) {
            $shop = $user->shop;

            return $shop !== null && $order->items()->where('shop_id', $shop->id)->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can cancel an order.
     */
    public function cancel(User $user, Order $order): bool
    {
        if (in_array($order->status, [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED], true)) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isShopOwner()) {
            $shop = $user->shop;
            if ($shop === null) {
                return false;
            }

            $hasShopOrders = $order->shopOrders()->exists();
            if ($hasShopOrders) {
                return $order->shopOrders()
                    ->where('shop_id', $shop->id)
                    ->whereNotIn('status', [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED])
                    ->exists();
            }

            return $order->items()->where('shop_id', $shop->id)->exists();
        }

        return $order->user_id === $user->id && $order->status === Order::STATUS_PENDING;
    }
}
