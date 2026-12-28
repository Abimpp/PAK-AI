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
        $totalLines = count($lines);
        $html = [];
        $listType = null; // 'ol' | 'ul' | null
        $liOpen = false;
        $subUlOpen = false;

        $closeSubUl = static function () use (&$html, &$subUlOpen): void {
            if ($subUlOpen) {
                $html[] = '</ul>';
                $subUlOpen = false;
            }
        };

        $closeLi = static function () use (&$html, &$liOpen, $closeSubUl): void {
            $closeSubUl();
            if ($liOpen) {
                $html[] = '</li>';
                $liOpen = false;
            }
        };

        $closeList = static function () use (&$html, &$listType, $closeLi): void {
            $closeLi();
            if ($listType !== null) {
                $html[] = $listType === 'ol' ? '</ol>' : '</ul>';
                $listType = null;
            }
        };

        $inline = static function (string $raw): string {
            $pattern = '~(\\$\\$[^\\n\\$]+\\$\\$|\\$[^\\n\\$]+\\$|\\\\\\\\\\[[^\\n]*?\\\\\\\\\\]|\\\\\\\\\\\\([^\\n]*?\\\\\\\\\\\\))~u';
            $parts = preg_split($pattern, $raw, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$raw];

            return collect($parts)->map(function (string $part): string {
                if (preg_match('/^\\$\\$[^\\n\\$]+\\$\\$$/', $part)) {
                    $latex = trim(substr($part, 2, -2));

                    return '<span class="katex-block block overflow-x-auto py-1" data-latex="'.e($latex).'"></span>';
                }
                if (preg_match('/^\\$[^\\n\\$]+\\$$/', $part)) {
                    $latex = trim(substr($part, 1, -1));

                    return '<span class="katex-math" data-latex="'.e($latex).'"></span>';
                }
                if (str_starts_with($part, '\\\\[') && str_ends_with($part, '\\\\]')) {
                    $latex = trim(substr($part, 2, -2));

                    return '<span class="katex-block block overflow-x-auto py-1" data-latex="'.e($latex).'"></span>';
                }
                if (str_starts_with($part, '\\\\(') && str_ends_with($part, '\\\\)')) {
                    $latex = trim(substr($part, 2, -2));

                    return '<span class="katex-math" data-latex="'.e($latex).'"></span>';
                }

                $formatted = '';
                $cursor = 0;

                while (str_contains(substr($part, $cursor), '\\(')) {
                    $start = strpos($part, '\\(', $cursor);
                    $end = $start === false ? false : strpos($part, '\\)', $start + 2);
                    if ($start === false || $end === false) {
                        break;
                    }

                    $prefix = substr($part, $cursor, $start - $cursor);
                    $prefix = e($prefix);
                    $prefix = preg_replace('/`([^`]+)`/', '<code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-semibold text-ai-ink">$1</code>', $prefix) ?? $prefix;
                    $prefix = preg_replace('/\\*\\*(.+?)\\*\\*/', '<strong class="font-semibold text-ink">$1</strong>', $prefix) ?? $prefix;
                    $prefix = preg_replace('/(?<!\\*)\\*(?!\\s)(.+?)(?<!\\s)\\*(?!\\*)/', '<em class="italic text-ink-muted">$1</em>', $prefix) ?? $prefix;
                    $formatted .= $prefix;

                    $latex = trim(substr($part, $start + 2, $end - $start - 2));
                    $formatted .= '<span class="katex-math" data-latex="'.e($latex).'"></span>';
                    $cursor = $end + 2;
                }

                $suffix = substr($part, $cursor);
                $suffix = e($suffix);
                $suffix = preg_replace('/`([^`]+)`/', '<code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-semibold text-ai-ink">$1</code>', $suffix) ?? $suffix;
                $suffix = preg_replace('/\\*\\*(.+?)\\*\\*/', '<strong class="font-semibold text-ink">$1</strong>', $suffix) ?? $suffix;
                $suffix = preg_replace('/(?<!\\*)\\*(?!\\s)(.+?)(?<!\\s)\\*(?!\\*)/', '<em class="italic text-ink-muted">$1</em>', $suffix) ?? $suffix;

                return $formatted.$suffix;
            })->implode('');
        };

        $nextNonEmptyLine = static function (int $fromIndex) use ($lines, $totalLines): ?string {
            for ($j = $fromIndex + 1; $j < $totalLines; $j++) {
                $candidate = trim($lines[$j]);
                if ($candidate !== '') {
                    return $lines[$j];
                }
            }

            return null;
        };

        for ($i = 0; $i < $totalLines; $i++) {
            $line = $lines[$i];
            $indent = strlen($line) - strlen(ltrim($line, " \t"));
            $trimmed = trim($line);

            if ($trimmed === '') {
                // Pertahankan <ol>/<ul> tetap terbuka bila baris isi berikutnya masih kelanjutan item list
                if ($listType === 'ol') {
                    $next = $nextNonEmptyLine($i);
                    if ($next !== null && preg_match('/^\d+\.\s+/', trim($next))) {
                        continue;
                    }
                } elseif ($listType === 'ul') {
                    $next = $nextNonEmptyLine($i);
                    if ($next !== null && preg_match('/^[-*•]\s+/', trim($next))) {
                        continue;
                    }
                }
                $closeList();

                continue;
            }

            if (preg_match('/^\\$\\$([^\\n]*?)\\$\\$$/', $trimmed, $math)) {
                $closeList();
                $html[] = '<span class="katex-block block overflow-x-auto py-1" data-latex="'.e(trim($math[1])).'"></span>';

                continue;
            }

            if (preg_match('/^\\\\\\[((.|\\n)*?)\\\\\\]$/', $trimmed, $math)) {
                $closeList();
                $html[] = '<span class="katex-block block overflow-x-auto py-1" data-latex="'.e(trim($math[1])).'"></span>';

                continue;
            }

            if (preg_match('/^([-*_])\1{2,}$/', $trimmed)) {
                $closeList();
                $html[] = '<hr class="my-3 border-slate-200">';

                continue;
            }

            if (preg_match('/^(#{1,3})\s+(.+)$/', $trimmed, $m)) {
                $closeList();
                $html[] = '<h3 class="pt-2 text-sm font-bold text-ink">'.$inline($m[2]).'</h3>';

                continue;
            }

            if (preg_match('/^>\s?(.*)$/', $trimmed, $m)) {
                $closeList();
                $html[] = '<blockquote class="rounded-lg border-l-3 border-amber-400 bg-amber-50/70 px-3 py-2 text-xs leading-relaxed text-ink">'.$inline($m[1]).'</blockquote>';

                continue;
            }

            // Item bernomor (1. 2. 3.)
            if (preg_match('/^(\d+)\.\s+(.+)$/', $trimmed, $m)) {
                $itemNumber = (int) $m[1];
                if ($listType !== 'ol') {
                    $closeList();
                    $html[] = '<ol start="'.$itemNumber.'" class="list-decimal space-y-3.5 pl-5 marker:font-semibold marker:text-ink">';
                    $listType = 'ol';
                } else {
                    $closeLi();
                }

                $html[] = '<li class="pl-0.5">';
                $html[] = '<div>'.$inline($m[2]).'</div>';
                $liOpen = true;

                continue;
            }

            // Item bullet (* / - / •)
            if (preg_match('/^[-*•]\s+(.+)$/', $trimmed, $m)) {
                // Sub-list di dalam item <ol> yang sedang aktif, atau bullet ber-indent di dalam <ul>
                if ($liOpen && ($listType === 'ol' || ($listType === 'ul' && $indent >= 2))) {
                    if (! $subUlOpen) {
                        $subMarker = $listType === 'ol' ? 'list-disc' : 'list-[circle]';
                        $html[] = '<ul class="mt-1.5 '.$subMarker.' space-y-1 pl-5 text-[13px] text-ink">';
                        $subUlOpen = true;
                    }
                    $html[] = '<li>'.$inline($m[1]).'</li>';

                    continue;
                }

                if ($listType !== 'ul') {
                    $closeList();
                    $html[] = '<ul class="list-disc space-y-2 pl-5">';
                    $listType = 'ul';
                } else {
                    $closeLi();
                }

                $html[] = '<li class="pl-0.5">';
                $html[] = '<div>'.$inline($m[1]).'</div>';
                $liOpen = true;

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
