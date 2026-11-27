<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\ShopOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public ?ShopOrder $shopOrder = null,
        public string $previousStatus = '',
    ) {
        $this->order->loadMissing('items');
        $this->shopOrder?->loadMissing(['items', 'shop']);
    }

    public function envelope(): Envelope
    {
        $status = ucfirst($this->shopOrder?->status ?? $this->order->status);
        $prefix = $this->shopOrder
            ? "Studio Update ({$this->shopOrder->shop_name}: {$status})"
            : "Order {$status}";

        return new Envelope(
            subject: "{$prefix} - {$this->order->order_number}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-status-updated',
        );
    }
}
