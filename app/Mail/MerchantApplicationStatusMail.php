<?php

namespace App\Mail;

use App\Models\MerchantApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MerchantApplicationStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public MerchantApplication $application)
    {
        $this->application->loadMissing('user');
    }

    public function envelope(): Envelope
    {
        $statusLabel = match ($this->application->status) {
            MerchantApplication::STATUS_APPROVED => 'Partner Application Approved',
            MerchantApplication::STATUS_REJECTED => 'Partner Application Update',
            default => 'Partner Application Received',
        };

        return new Envelope(
            subject: "{$statusLabel} - {$this->application->shop_name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.merchant-application-status',
        );
    }
}
