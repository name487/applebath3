<?php

namespace App\Mail;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Catalogue;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent to the customer when staff move their order on, for example to "Quotation sent".
 */
class OrderStatusChanged extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public Order $order) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = match ($this->order->status) {
            OrderStatus::Quoted => "Your quotation for order {$this->order->reference}",
            OrderStatus::Confirmed => "Order {$this->order->reference} is confirmed",
            OrderStatus::Delivered => "Order {$this->order->reference} has been delivered",
            OrderStatus::Cancelled => "Order {$this->order->reference} has been cancelled",
            OrderStatus::New => "Update on order {$this->order->reference}",
        };

        return new Envelope(
            replyTo: [new Address(config('shop.notify_email'), Catalogue::payload()['site']['company'] ?? null)],
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.orders.status',
            with: ['site' => Catalogue::payload()['site']],
        );
    }
}
