<?php

namespace App\Enums;

enum PromotionType: string
{
    case Bundling = 'bundling';
    case Discount = 'discount';
    case Decoy = 'decoy';

    public function label(): string
    {
        return match ($this) {
            self::Bundling => 'Bundling',
            self::Discount => 'Diskon',
            self::Decoy => 'Decoy Product',
        };
    }
}
