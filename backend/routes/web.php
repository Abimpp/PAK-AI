<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MarginReportController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard', [DashboardController::class, 'index']);
Route::get('/buku-resep', [RecipeController::class, 'index'])->name('recipes.index');
Route::get('/rekomendasi-ai', [RecommendationController::class, 'index'])->name('recommendations.index');
Route::get('/stok-belanja', [StockController::class, 'index'])->name('stocks.index');
Route::get('/promo-bundling', [PromoController::class, 'index'])->name('promos.index');
Route::get('/laporan-margin', [MarginReportController::class, 'index'])->name('reports.margin');
