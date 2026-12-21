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
}
