<?php

namespace App\Enums;

enum AiRecommendationType: string
{
    case Bundling = 'bundling';
    case Ingredient = 'ingredient';
    case SalesStrategy = 'sales_strategy';
    case PriceAdjustment = 'price_adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Bundling => 'Promo Bundling',
            self::Ingredient => 'Alternatif Bahan Baku',
            self::SalesStrategy => 'Strategi Penjualan',
            self::PriceAdjustment => 'Penyesuaian Harga',
        };
    }

    public function countsTowardPromoCap(): bool
    {
        return in_array($this, [self::Bundling, self::SalesStrategy], true);
    }
}
