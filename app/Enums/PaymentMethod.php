<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case Razorpay = 'razorpay';

    /**
     * The label shown to customers and staff.
     */
    public function label(): string
    {
        return match ($this) {
            self::Cod => 'Cash on delivery',
            self::Razorpay => 'Paid online (Razorpay)',
        };
    }
}
