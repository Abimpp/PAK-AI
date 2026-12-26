<?php

namespace App\Enums;

enum SaleStatus: string
{
    case Paid = 'paid';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Paid => 'Selesai',
            self::Void => 'Dibatalkan',
        };
    }
}
