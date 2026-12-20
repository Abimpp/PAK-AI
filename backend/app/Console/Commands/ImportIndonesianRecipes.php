<?php

namespace App\Console\Commands;

use App\Services\CuanJujur\RecipeImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportIndonesianRecipes extends Command
{
    protected $signature = 'cuanjujur:import-recipes
        {path : Path ke folder berisi CSV Kaggle (dataset-ayam.csv, dll.) atau 1 file CSV}
        {--fresh : Kosongkan tabel cj_recipe_references sebelum impor}
        {--limit=0 : Batas baris per file (0 = semua)}';

    protected $description = 'Impor dataset Indonesian Food Recipes (Kaggle) ke tabel cj_recipe_references';

    public function handle(): int
    {
        $path = (string) $this->argument('path');
        $limit = max(0, (int) $this->option('limit'));

        $files = [];
        if (is_dir($path)) {
            $files = glob(rtrim($path, '/\\') . DIRECTORY_SEPARATOR . '*.csv') ?: [];
        } elseif (is_file($path)) {
            $files = [$path];
        }

        if (!$files) {
            $this->error("Tidak ditemukan file CSV pada path: {$path}");
            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            DB::table('cj_recipe_references')->truncate();
            $this->info('Tabel cj_recipe_references dikosongkan.');
        }

        $total = 0;
        foreach ($files as $file) {
            $cat = RecipeImporter::detectCategory($file);
            $n = RecipeImporter::importCsv($file, $cat, $limit);
            $total += $n;
            $this->line(basename($file) . " ({$cat}): {$n} resep");
        }

        $this->info("Selesai: {$total} resep Indonesia berhasil diimpor.");
        return self::SUCCESS;
    }
}
