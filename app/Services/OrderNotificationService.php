<?php

namespace App\Services;

use App\Mail\MerchantApplicationStatusMail;
use App\Mail\NewShopOrderMail;
use App\Mail\OrderConfirmationMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Mail\ReturnRequestUpdatedMail;
use App\Mail\ShopStatusUpdatedMail;
use App\Models\MerchantApplication;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\Shop;
use App\Models\ShopOrder;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class OrderNotificationService
{
    /**
     * Notify the customer and every fulfilling studio when an order is created or finalized.
     */
    public function sendOrderPlacedNotifications(Order $order, bool $notifyCustomer = true, bool $notifyMerchants = true): void
    {
        $order->loadMissing(['items.shop', 'shopOrders.items', 'shopOrders.shop.owner']);

        if ($notifyCustomer && filled($order->customer_email)) {
            $this->safeSend($order->customer_email, new OrderConfirmationMail($order));
        }

        if ($notifyMerchants) {
            $this->sendMerchantAlerts($order);
        }
    }

    /**
     * Alert each partner studio about their own line items in a new paid/confirmed order.
     */
    public function sendMerchantAlerts(Order $order): void
    {
        $order->loadMissing(['shopOrders.items', 'shopOrders.shop.owner']);

        foreach ($order->shopOrders as $shopOrder) {
            $recipient = $shopOrder->shop?->email ?: $shopOrder->shop?->owner?->email;
            if (! filled($recipient)) {
                continue;
            }

            $this->safeSend($recipient, new NewShopOrderMail($order, $shopOrder));
        }
    }

    /**
     * Notify the customer when their overall order or an individual studio fulfillment changes status.
     */
    public function sendCustomerStatusUpdate(Order $order, ?ShopOrder $shopOrder = null, string $previousStatus = ''): void
    {
        if (! filled($order->customer_email)) {
            return;
        }

        $currentStatus = $shopOrder?->status ?? $order->status;
        if ($previousStatus !== '' && $currentStatus === $previousStatus) {
            return;
        }

        $this->safeSend($order->customer_email, new OrderStatusUpdatedMail($order, $shopOrder, $previousStatus));
    }

    /**
     * Notify a shop owner when an administrator updates showroom verification or active status.
     */
    public function sendShopStatusUpdate(Shop $shop, string $eventType): void
    {
        $shop->loadMissing('owner');
        $recipient = $shop->owner?->email ?: $shop->email;

        if (! filled($recipient)) {
            return;
        }

        $this->safeSend($recipient, new ShopStatusUpdatedMail($shop, $eventType));
    }

    /**
     * Notify a merchant applicant when their partner showroom application is approved or rejected.
     */
    public function sendMerchantApplicationUpdate(MerchantApplication $application): void
    {
        $application->loadMissing('user');
        $recipient = $application->user?->email;

        if (! filled($recipient)) {
            return;
        }

        $this->safeSend($recipient, new MerchantApplicationStatusMail($application));
    }

    /**
     * Alert the fulfilling studio (or fallback to support) when a buyer requests a return.
     */
    public function sendReturnSubmittedAlert(ReturnRequest $returnRequest): void
    {
        $returnRequest->loadMissing(['order', 'shopOrder.shop.owner', 'shop.owner']);
        $shop = $returnRequest->shop ?? $returnRequest->shopOrder?->shop;
        $recipient = $shop?->email ?: $shop?->owner?->email;

        if (! filled($recipient)) {
            return;
        }

        $this->safeSend($recipient, new ReturnRequestUpdatedMail($returnRequest, forMerchant: true));
    }

    /**
     * Notify the buyer when a studio or admin resolves their return/refund request.
     */
    public function sendReturnResolvedNotice(?ReturnRequest $returnRequest): void
    {
        if (! $returnRequest) {
            return;
        }

        $returnRequest->loadMissing(['order', 'shopOrder', 'shop']);
        $recipient = $returnRequest->requester_email ?: $returnRequest->order?->customer_email;

        if (! filled($recipient)) {
            return;
        }

        $this->safeSend($recipient, new ReturnRequestUpdatedMail($returnRequest, forMerchant: false));
    }

    private function safeSend(string $recipient, Mailable $mailable): void
    {
        try {
            Mail::to($recipient)->send($mailable);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
