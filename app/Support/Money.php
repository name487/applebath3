<?php

namespace App\Support;

class Money
{
    /**
     * Rupees with Indian digit grouping (₹2,24,200), or "Price on Request" for 0.
     */
    public static function format(?int $amount): string
    {
        if (! $amount) {
            return 'Price on Request';
        }

        $digits = (string) $amount;
        $lastThree = substr($digits, -3);
        $rest = substr($digits, 0, -3);

        return '₹'.($rest === '' ? $lastThree : preg_replace('/\B(?=(\d{2})+$)/', ',', $rest).','.$lastThree);
    }
}
