<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Format
{
    private const MONTHS_SHORT = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    private const MONTHS_FULL = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public static function rupiah(float|int|string|null $amount, bool $withSign = false): string
    {
        $value = (float) ($amount ?? 0);
        $rounded = (int) round(abs($value));
        $formatted = 'Rp '.number_format($rounded, 0, ',', '.');

        if ($value < 0) {
            return '- '.$formatted;
        }

        if ($withSign && $value > 0) {
            return '+ '.$formatted;
        }

        return $formatted;
    }

    public static function percent(float $ratio, int $decimals = 1): string
    {
        return number_format($ratio * 100, $decimals, ',', '.').'%';
    }

    public static function dateShort(?CarbonInterface $date): string
    {
        if (! $date) {
            return '-';
        }

        $local = $date->copy()->timezone('Asia/Jakarta');

        return $local->format('d').' '.self::MONTHS_SHORT[$local->month].' '.$local->format('Y');
    }

    public static function dateTimeShort(?CarbonInterface $date): string
    {
        if (! $date) {
            return '-';
        }

        $local = $date->copy()->timezone('Asia/Jakarta');

        return self::dateShort($local).', '.$local->format('H:i');
    }

    public static function monthYear(?CarbonInterface $date): string
    {
        if (! $date) {
            return '-';
        }

        $local = $date->copy()->timezone('Asia/Jakarta');

        return self::MONTHS_FULL[$local->month].' '.$local->format('Y');
    }

    public static function quantity(float|int $amount, string $unit): string
    {
        $normalized = mb_strtolower(trim($unit));
        $val = (float) $amount;

        if ($normalized === 'gram' && abs($val) >= 1000) {
            return self::cleanDecimal($val / 1000).' kg';
        }

        if ($normalized === 'ml' && abs($val) >= 1000) {
            return self::cleanDecimal($val / 1000).' L';
        }

        $displayUnit = match ($normalized) {
            'gram' => 'gr',
            'ml' => 'ml',
            default => $unit,
        };

        return self::cleanDecimal($val).' '.$displayUnit;
    }

    private static function cleanDecimal(float $value): string
    {
        $rounded = round($value, 2);
        if (abs($rounded - round($rounded)) < 0.001) {
            return number_format($rounded, 0, ',', '.');
        }

        return rtrim(rtrim(number_format($rounded, 2, ',', '.'), '0'), ',');
    }
}
