<?php

namespace App\Enums;

enum ServiceRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Completed = 'completed';
    case Withdrawn = 'withdrawn';

    /**
     * The label shown to customers and staff.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for our team',
            self::Approved => 'Approved',
            self::Rejected => 'Not approved',
            self::Completed => 'Completed',
            self::Withdrawn => 'Withdrawn',
        };
    }

    /**
     * Whether the request still needs the team, so the customer cannot open another one.
     */
    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::Approved], true);
    }
}
