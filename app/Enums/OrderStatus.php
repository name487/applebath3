<?php

namespace App\Enums;

enum OrderStatus: string
{
    case New = 'new';
    case Quoted = 'quoted';
    case Confirmed = 'confirmed';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /**
     * The label shown in the admin panel.
     */
    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * The label shown to the customer in their account.
     */
    public function customerLabel(): string
    {
        return match ($this) {
            self::New => 'Received',
            self::Quoted => 'Quotation sent',
            self::Confirmed => 'Confirmed',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }
}
