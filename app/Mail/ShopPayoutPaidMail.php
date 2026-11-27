<?php

namespace App\Mail;

use App\Models\ShopPayout;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ShopPayoutPaidMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public ShopPayout $payout)
    {
        $this->payout->loadMissing(['shop.owner', 'shopOrders.order']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Studio Payout Settled ({$this->payout->reference_number}) - {$this->payout->shop?->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.shop-payout-paid',
        );
    }
}
