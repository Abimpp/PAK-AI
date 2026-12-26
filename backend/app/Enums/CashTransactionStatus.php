<?php

namespace App\Enums;

enum CashTransactionStatus: string
{
    case Posted = 'posted';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Posted => 'Tercatat',
            self::Void => 'Dibatalkan',
        };
    }
}
