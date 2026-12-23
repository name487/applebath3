<?php

namespace App\Enums;

/**
 * What a customer asks for about one of their orders.
 */
enum ServiceRequestType: string
{
    case Cancel = 'cancel';
    case Return = 'return';
    case Replacement = 'replacement';
    case Other = 'other';

    /**
     * The label shown to customers and staff.
     */
    public function label(): string
    {
        return match ($this) {
            self::Cancel => 'Cancel the order',
            self::Return => 'Return and refund',
            self::Replacement => 'Replacement',
            self::Other => 'Other issue',
        };
    }

    /**
     * The reasons a customer can pick for this kind of request, from config/shop.php.
     *
     * @return list<string>
     */
    public function reasons(): array
    {
        return config('shop.service_reasons.'.$this->value, []);
    }
}
