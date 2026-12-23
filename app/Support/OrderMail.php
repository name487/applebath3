<?php

namespace App\Support;

use App\Mail\OrderConfirmation;
use App\Mail\OrderReceived;
use App\Models\Order;

/**
 * The emails for a newly placed order: the notice to the shop and the customer's confirmation.
 * A cash-on-delivery order sends them at once; an online order once it is paid.
 */
class OrderMail
{
    public static function placed(Order $order): void
    {
        MailAfterResponse::to(config('shop.notify_email'), new OrderReceived($order));
        MailAfterResponse::to($order->email, new OrderConfirmation($order));
    }
}
