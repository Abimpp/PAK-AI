<?php

namespace App\Services\CuanJujur;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class RecipeImporter
{
    private const KNOWN_CATEGORIES = ['ayam', 'kambing', 'sapi', 'telur', 'tahu', 'ikan', 'tempe', 'udang'];

    public static function detectCategory(string $filename, ?string $fallback = null): string
    {
        $base = mb_strtolower(pathinfo($filename, PATHINFO_FILENAME));
        foreach (self::KNOWN_CATEGORIES as $cat) {
            if (str_contains($base, $cat)) {
                return $cat;
            }
        }
        return $fallback ?: 'umum';
    }

    public static function importCsv(string $filePath, ?string $category = null, int $limit = 0): int
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new RuntimeException("File CSV tidak dapat dibaca: {$filePath}");
        }

        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new RuntimeException("Gagal membuka file CSV: {$filePath}");
        }

        try {
            $header = fgetcsv($handle);
            if (!$header) {
                return 0;
            }

            $map = [];
            foreach ($header as $idx => $col) {
                $clean = mb_strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $col) ?? ''));
                $map[$clean] = $idx;
            }

            $titleIdx = $map['title'] ?? null;
            $ingIdx = $map['ingredients'] ?? null;
            $stepsIdx = $map['steps'] ?? null;
            $lovesIdx = $map['loves'] ?? $map['love'] ?? null;
            $urlIdx = $map['url'] ?? null;

            if ($titleIdx === null || $ingIdx === null || $stepsIdx === null) {
                throw new RuntimeException('Header CSV wajib memiliki kolom Title, Ingredients, dan Steps.');
            }

            $cat = $category ?: self::detectCategory($filePath);
            $now = now();
            $chunk = [];
            $count = 0;

            while (($row = fgetcsv($handle)) !== false) {
                $title = trim((string) ($row[$titleIdx] ?? ''));
                $ings = trim((string) ($row[$ingIdx] ?? ''));
                $steps = trim((string) ($row[$stepsIdx] ?? ''));
                if ($title === '' || $ings === '') {
                    continue;
                }

                $loves = $lovesIdx !== null ? max(0, (int) preg_replace('/\D+/', '', (string) ($row[$lovesIdx] ?? '0'))) : 0;
                $url = $urlIdx !== null ? mb_substr(trim((string) ($row[$urlIdx] ?? '')), 0, 500) : null;

                $chunk[] = [
                    'category' => mb_substr($cat, 0, 30),
                    'title' => mb_substr($title, 0, 255),
                    'ingredients' => $ings,
                    'steps' => $steps,
                    'loves' => $loves,
                    'url' => $url !== '' ? $url : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $count++;

                if (count($chunk) >= 500) {
                    DB::table('cj_recipe_references')->insert($chunk);
                    $chunk = [];
                }

                if ($limit > 0 && $count >= $limit) {
                    break;
                }
            }

            if ($chunk) {
                DB::table('cj_recipe_references')->insert($chunk);
            }

            return $count;
        } finally {
            fclose($handle);
        }
    }
}
