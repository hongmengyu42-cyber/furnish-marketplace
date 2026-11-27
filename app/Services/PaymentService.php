<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class PaymentService
{
    /**
     * Process payment for an order according to its selected payment method.
     *
     * @return array{payment_status: string, order_status: string, reference: ?string, redirect_url: ?string}
     */
    public function process(Order $order): array
    {
        if ($order->payment_method === Order::PAYMENT_METHOD_COD) {
            return [
                'payment_status' => Order::PAYMENT_PENDING,
                'order_status' => Order::STATUS_PENDING,
                'reference' => null,
                'redirect_url' => null,
            ];
        }

        if ($order->payment_method === Order::PAYMENT_METHOD_CARD) {
            $stripeSecret = config('services.stripe.secret');

            if (! empty($stripeSecret)) {
                return $this->createStripeCheckoutSession($order, $stripeSecret);
            }

            if (app()->isProduction()) {
                throw new RuntimeException('Card payments are currently unavailable. Please configure Stripe credentials.');
            }

            return [
                'payment_status' => Order::PAYMENT_PAID,
                'order_status' => Order::STATUS_PROCESSING,
                'reference' => 'TEST-'.strtoupper(Str::random(12)),
                'redirect_url' => null,
            ];
        }

        throw new RuntimeException("Unsupported payment method [{$order->payment_method}].");
    }

    /**
     * Verify a Stripe webhook signature header (t=...,v1=...).
     */
    public function verifyStripeSignature(string $payload, ?string $signatureHeader, string $secret): bool
    {
        if (empty($signatureHeader) || empty($secret)) {
            return false;
        }

        $parts = [];
        foreach (explode(',', $signatureHeader) as $segment) {
            if (str_contains($segment, '=')) {
                [$key, $value] = explode('=', trim($segment), 2);
                $parts[$key][] = $value;
            }
        }

        $timestamp = $parts['t'][0] ?? null;
        $signatures = $parts['v1'] ?? [];

        if (! $timestamp || empty($signatures) || abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

        foreach ($signatures as $candidate) {
            if (hash_equals($expected, $candidate)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Create a Stripe Checkout Session via Stripe's REST API.
     *
     * @return array{payment_status: string, order_status: string, reference: ?string, redirect_url: ?string}
     */
    private function createStripeCheckoutSession(Order $order, string $stripeSecret): array
    {
        $response = Http::withToken($stripeSecret)
            ->asForm()
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'payment',
                'customer_email' => $order->customer_email,
                'client_reference_id' => $order->order_number,
                'success_url' => route('checkout.success', $order).'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('checkout.index'),
                'line_items[0][price_data][currency]' => 'usd',
                'line_items[0][price_data][product_data][name]' => "Furnish Order {$order->order_number}",
                'line_items[0][price_data][unit_amount]' => (int) round((float) $order->total * 100),
                'line_items[0][quantity]' => 1,
                'metadata[order_number]' => $order->order_number,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Unable to initialize Stripe checkout session.');
        }

        $payload = $response->json();

        return [
            'payment_status' => Order::PAYMENT_PENDING,
            'order_status' => Order::STATUS_PENDING,
            'reference' => $payload['id'] ?? null,
            'redirect_url' => $payload['url'] ?? null,
        ];
    }
}
