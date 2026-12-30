<?php

namespace App\Enums;

enum PaymentGatewayProvider: string
{
    case Midtrans = 'midtrans';

    public function label(): string
    {
        return match ($this) {
            self::Midtrans => 'Midtrans',
        };
    }
}
