<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ShopOrder;
use App\Services\OrderInventoryService;
use App\Services\OrderNotificationService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StripeWebhookController extends Controller
{
    public function __construct(
        private PaymentService $payments,
        private OrderInventoryService $inventory,
        private OrderNotificationService $notifications,
    ) {}

    /**
     * Handle incoming Stripe webhook events idempotently with atomic inventory recovery and alerts.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $webhookSecret = (string) config('services.stripe.webhook_secret');
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');

        if ($webhookSecret === '' || ! $this->payments->verifyStripeSignature($payload, $signature, $webhookSecret)) {
            return response()->json(['error' => 'Invalid signature.'], 400);
        }

        $event = json_decode($payload, true);
        if (! is_array($event)) {
            return response()->json(['error' => 'Invalid JSON payload.'], 400);
        }

        $eventId = ! empty($event['id']) ? (string) $event['id'] : null;
        $type = (string) ($event['type'] ?? '');
        $object = is_array($event['data']['object'] ?? null) ? $event['data']['object'] : [];

        $orderNumber = $object['metadata']['order_number'] ?? $object['client_reference_id'] ?? null;
        $paymentReference = $object['payment_intent'] ?? $object['id'] ?? null;

        $postNotification = null;

        $duplicate = DB::transaction(function () use ($eventId, $type, $object, $orderNumber, $paymentReference, &$postNotification): bool {
            if ($eventId !== null) {
                if (DB::table('webhook_events')->where('event_id', $eventId)->exists()) {
                    return true;
                }

                DB::table('webhook_events')->insert([
                    'provider' => 'stripe',
                    'event_id' => $eventId,
                    'type' => $type !== '' ? $type : 'unknown',
                    'processed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $orderQuery = Order::with(['shopOrders.items', 'items'])->lockForUpdate();

            if ($orderNumber) {
                $order = $orderQuery->where('order_number', $orderNumber)->first();
            } elseif ($paymentReference) {
                $order = $orderQuery->where('payment_reference', $paymentReference)->first();
            } else {
                $order = null;
            }

            if (! $order) {
                return false;
            }

            $previousStatus = $order->status;

            if ($type === 'checkout.session.completed') {
                $wasUnpaid = $order->payment_status !== Order::PAYMENT_PAID;
                $nextStatus = $order->status === Order::STATUS_PENDING ? Order::STATUS_PROCESSING : $order->status;

                $order->update([
                    'payment_status' => Order::PAYMENT_PAID,
                    'status' => $nextStatus,
                    'payment_reference' => $object['payment_intent'] ?? $object['id'] ?? $order->payment_reference,
                ]);

                $order->shopOrders()
                    ->where('status', Order::STATUS_PENDING)
                    ->update(['status' => Order::STATUS_PROCESSING]);

                $order->shopOrders()
                    ->where('status', '!=', Order::STATUS_CANCELLED)
                    ->where('payout_status', ShopOrder::PAYOUT_UNPAID)
                    ->update(['payout_status' => ShopOrder::PAYOUT_READY]);

                if ($wasUnpaid) {
                    $postNotification = ['order_id' => $order->id, 'kind' => 'completed', 'previous' => $previousStatus];
                }
            } elseif (in_array($type, ['checkout.session.expired', 'payment_intent.payment_failed'], true)) {
                if ($order->payment_status !== Order::PAYMENT_PAID) {
                    $this->inventory->cancelOrder($order, Order::PAYMENT_FAILED);
                    $postNotification = ['order_id' => $order->id, 'kind' => 'status', 'previous' => $previousStatus];
                }
            } elseif (in_array($type, ['charge.refunded', 'charge.refund.updated'], true)) {
                $isFullRefund = (bool) ($object['refunded'] ?? true)
                    || (isset($object['amount'], $object['amount_refunded']) && (int) $object['amount_refunded'] >= (int) $object['amount']);

                if ($isFullRefund && $order->status !== Order::STATUS_DELIVERED) {
                    $this->inventory->cancelOrder($order, Order::PAYMENT_REFUNDED);
                    $postNotification = ['order_id' => $order->id, 'kind' => 'status', 'previous' => $previousStatus];
                } else {
                    $order->update(['payment_status' => Order::PAYMENT_REFUNDED]);
                }
            }

            return false;
        });

        if (! $duplicate && $postNotification !== null) {
            $order = Order::with(['items.shop', 'shopOrders.items', 'shopOrders.shop.owner'])->find($postNotification['order_id']);
            if ($order) {
                if ($postNotification['kind'] === 'completed') {
                    $this->notifications->sendMerchantAlerts($order);
                    $this->notifications->sendCustomerStatusUpdate($order, null, $postNotification['previous']);
                } else {
                    $this->notifications->sendCustomerStatusUpdate($order, null, $postNotification['previous']);
                }
            }
        }

        return response()->json([
            'received' => true,
            'duplicate' => $duplicate,
        ]);
    }
}
