<?php

namespace App\Enums;

enum QrisMode: string
{
    case Local = 'local';
    case Gateway = 'gateway';

    public function label(): string
    {
        return match ($this) {
            self::Local => 'QRIS Warung (Lokal)',
            self::Gateway => 'QRIS Otomatis (Payment Gateway)',
        };
    }
}
