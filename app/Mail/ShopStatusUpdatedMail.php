<?php

namespace App\Mail;

use App\Models\Shop;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ShopStatusUpdatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Shop $shop,
        public string $eventType,
    ) {
        $this->shop->loadMissing('owner');
    }

    public function envelope(): Envelope
    {
        $title = match ($this->eventType) {
            'verified' => 'Showroom Verified & Live',
            'unverified' => 'Showroom Returned to Pending Review',
            'suspended' => 'Showroom Suspended from Storefront',
            'reactivated' => 'Showroom Reactivated',
            default => 'Showroom Status Update',
        };

        return new Envelope(
            subject: "{$title} - {$this->shop->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.shop-status-updated',
        );
    }
}
