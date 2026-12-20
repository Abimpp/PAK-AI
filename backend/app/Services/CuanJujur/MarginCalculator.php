<?php
namespace App\Services\CuanJujur;

class MarginCalculator
{
    public static function margin(float $price, float $cost, float $fee): float
    {
        return $price > 0 ? ($price * (1 - $fee) - $cost) / $price : 0.0;
    }

    /** Harga minimum, dibulatkan ke atas per Rp500; null jika target mustahil. */
    public static function minPrice(float $cost, float $fee, float $target): ?int
    {
        $d = 1 - $fee - $target;
        return $d > 0 ? (int) (ceil(round($cost / $d, 2) / 500) * 500) : null;
    }
}
