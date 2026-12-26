<?php

namespace App\Enums;

enum PromotionItemRole: string
{
    case Item = 'item';
    case Target = 'target';
    case Decoy = 'decoy';

    public function label(): string
    {
        return match ($this) {
            self::Item => 'Item Paket',
            self::Target => 'Target Utama',
            self::Decoy => 'Pembanding (Decoy)',
        };
    }
}
