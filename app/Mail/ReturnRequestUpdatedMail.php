<?php

namespace App\Mail;

use App\Models\ReturnRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReturnRequestUpdatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public ReturnRequest $returnRequest,
        public bool $forMerchant = false,
    ) {
        $this->returnRequest->loadMissing(['order', 'shopOrder', 'shop']);
    }

    public function envelope(): Envelope
    {
        $orderNumber = $this->returnRequest->order?->order_number ?? 'Order';

        $subject = $this->forMerchant
            ? "New Return Request - {$orderNumber}"
            : 'Return Request '.ucfirst($this->returnRequest->status)." - {$orderNumber}";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.return-request-updated',
        );
    }
}
