<?php

namespace App\Enums;

enum SaleStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Bayar',
            self::Paid => 'Selesai',
            self::Void => 'Dibatalkan',
        };
    }
}
