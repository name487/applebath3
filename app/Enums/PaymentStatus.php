<?php

namespace App\Enums;

enum PaymentStatus: string
{
    /** Cash on delivery not yet collected, or an online payment not yet made. */
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Refunded = 'refunded';

    /**
     * The label shown to customers and staff.
     */
    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Not paid',
            self::Paid => 'Paid',
            self::Refunded => 'Refunded',
        };
    }
}
