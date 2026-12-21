<?php

namespace App\Enums;

enum CouponType: string
{
    case Percent = 'percent';
    case Flat = 'flat';

    /**
     * The label shown in the admin panel.
     */
    public function label(): string
    {
        return match ($this) {
            self::Percent => 'Percent off',
            self::Flat => 'Rupees off',
        };
    }
}
