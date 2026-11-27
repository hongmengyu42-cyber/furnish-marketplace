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

class NewShopOrderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public ShopOrder $shopOrder,
    ) {
        $this->shopOrder->loadMissing(['items', 'shop']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "New Studio Order - {$this->order->order_number} ({$this->shopOrder->shop_name})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-shop-order',
        );
    }
}
