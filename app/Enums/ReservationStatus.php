<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Pending = 'pending';
    case Ready = 'ready';
    case Fulfilled = 'fulfilled';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'In queue',
            self::Ready => 'Ready for pickup',
            self::Fulfilled => 'Fulfilled',
            self::Cancelled => 'Cancelled',
            self::Rejected => 'Rejected',
            self::Expired => 'Expired',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::Ready], true);
    }
}
