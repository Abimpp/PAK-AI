<?php

namespace App\Enums;

enum PromotionSource: string
{
    case Manual = 'manual';
    case Ai = 'ai';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Dibuat Manual',
            self::Ai => 'Disetujui dari AI',
        };
    }
}
