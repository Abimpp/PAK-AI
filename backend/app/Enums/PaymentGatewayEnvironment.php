<?php

namespace App\Enums;

enum PaymentGatewayEnvironment: string
{
    case Sandbox = 'sandbox';
    case Production = 'production';

    public function label(): string
    {
        return match ($this) {
            self::Sandbox => 'Sandbox (Uji Coba)',
            self::Production => 'Live (Produksi)',
        };
    }
}
