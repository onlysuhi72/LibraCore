<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Borrower = 'borrower';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Borrower => 'Borrower',
        };
    }
}
