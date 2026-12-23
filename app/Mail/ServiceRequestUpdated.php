<?php

namespace App\Mail;

use App\Models\ServiceRequest;
use App\Support\Catalogue;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the customer the team's answer to their cancel, return or replacement request.
 */
class ServiceRequestUpdated extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public ServiceRequest $serviceRequest) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address(config('shop.notify_email'), Catalogue::payload()['site']['company'] ?? null)],
            subject: "Your {$this->lower()} request for order {$this->serviceRequest->order->reference}: {$this->serviceRequest->status->label()}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.requests.updated',
            with: ['site' => Catalogue::payload()['site'], 'kind' => $this->lower()],
        );
    }

    private function lower(): string
    {
        return mb_strtolower($this->serviceRequest->type->label());
    }
}
