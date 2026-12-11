<?php

namespace App\Enums;

enum BookCopyStatus: string
{
    case Available = 'available';
    case Borrowed = 'borrowed';
    case Reserved = 'reserved';
    case Maintenance = 'maintenance';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Borrowed => 'Borrowed',
            self::Reserved => 'Reserved',
            self::Maintenance => 'Under maintenance',
            self::Lost => 'Lost',
        };
    }
}
