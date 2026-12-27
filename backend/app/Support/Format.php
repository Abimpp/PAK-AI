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

    public static function chatMarkdown(string $text): string
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
        $html = [];
        $listType = null;

        $closeList = static function () use (&$html, &$listType): void {
            if ($listType !== null) {
                $html[] = $listType === 'ol' ? '</ol>' : '</ul>';
                $listType = null;
            }
        };

        $inline = static function (string $raw): string {
            $safe = e($raw);
            $safe = preg_replace('/`([^`]+)`/', '<code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-semibold text-ai-ink">$1</code>', $safe) ?? $safe;
            $safe = preg_replace('/\*\*(.+?)\*\*/', '<strong class="font-semibold text-ink">$1</strong>', $safe) ?? $safe;
            $safe = preg_replace('/(?<!\*)\*(?!\s)(.+?)(?<!\s)\*(?!\*)/', '<em class="italic text-ink-muted">$1</em>', $safe) ?? $safe;

            return $safe;
        };

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if ($trimmed === '') {
                $closeList();

                continue;
            }

            if (preg_match('/^([-*_])\1{2,}$/', $trimmed)) {
                $closeList();
                $html[] = '<hr class="my-2 border-slate-200">';

                continue;
            }

            if (preg_match('/^(#{1,3})\s+(.+)$/', $trimmed, $m)) {
                $closeList();
                $html[] = '<h3 class="pt-1 text-sm font-bold text-ink">'.$inline($m[2]).'</h3>';

                continue;
            }

            if (preg_match('/^>\s?(.*)$/', $trimmed, $m)) {
                $closeList();
                $html[] = '<blockquote class="rounded-lg border-l-3 border-amber-400 bg-amber-50/70 px-3 py-2 text-xs leading-relaxed text-ink">'.$inline($m[1]).'</blockquote>';

                continue;
            }

            if (preg_match('/^[-*•]\s+(.+)$/', $trimmed, $m)) {
                if ($listType !== 'ul') {
                    $closeList();
                    $html[] = '<ul class="list-disc space-y-1 pl-5">';
                    $listType = 'ul';
                }
                $html[] = '<li>'.$inline($m[1]).'</li>';

                continue;
            }

            if (preg_match('/^\d+\.\s+(.+)$/', $trimmed, $m)) {
                if ($listType !== 'ol') {
                    $closeList();
                    $html[] = '<ol class="list-decimal space-y-1 pl-5">';
                    $listType = 'ol';
                }
                $html[] = '<li>'.$inline($m[1]).'</li>';

                continue;
            }

            $closeList();
            $html[] = '<p>'.$inline($trimmed).'</p>';
        }

        $closeList();

        return implode("\n", $html);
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
