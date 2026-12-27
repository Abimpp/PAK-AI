<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashflowController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Screen 1 — Dashboard Ringkasan
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Screen 2 — Kasir (POS) Multi-Item
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');

    // Screen 3A — Riwayat Transaksi Penjualan
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export');
    Route::post('/transactions/{sale}/void', [TransactionController::class, 'void'])->name('transactions.void');

    // Screen 3B — Buku Arus Kas (Masuk & Keluar)
    Route::get('/cashflow', [CashflowController::class, 'index'])->name('cashflow.index');
    Route::post('/cashflow', [CashflowController::class, 'store'])->name('cashflow.store');
    Route::get('/cashflow/export', [CashflowController::class, 'export'])->name('cashflow.export');
    Route::post('/cashflow/{cashTransaction}/void', [CashflowController::class, 'void'])->name('cashflow.void');

    Route::get('/products', fn () => view('coming-soon', [
        'title' => 'Produk & Resep',
        'subtitle' => 'Kelola daftar menu, kategori, resep BOM, HPP otomatis, dan margin keuntungan.',
        'icon' => 'products',
        'description' => 'Screen 4A (Produk, Kategori & Resep) akan dibangun setelah Riwayat & Arus Kas.',
    ]))->name('products.index');

    // Screen 4B — Stok Bahan Baku & Riwayat Harga
    Route::get('/ingredients', [IngredientController::class, 'index'])->name('ingredients.index');
    Route::post('/ingredients', [IngredientController::class, 'store'])->name('ingredients.store');
    Route::put('/ingredients/{ingredient}', [IngredientController::class, 'update'])->name('ingredients.update');
    Route::post('/ingredients/{ingredient}/stock-price', [IngredientController::class, 'updateStockAndPrice'])->name('ingredients.stock-price');
    Route::post('/ingredients/{ingredient}/adjust-stock', [IngredientController::class, 'adjustStock'])->name('ingredients.adjust-stock');
    Route::delete('/ingredients/{ingredient}', [IngredientController::class, 'destroy'])->name('ingredients.destroy');

    Route::get('/ai/bundling', fn () => view('coming-soon', [
        'title' => 'Asisten AI — Rekomendasi Bundling',
        'subtitle' => 'Antrean persetujuan promo bundling AI (maks. 5 slot pending) dengan jejak eksekusi agen.',
        'icon' => 'sparkles',
        'description' => 'Screen 5A–5C (Agentic AI Engine & Asisten AI) akan dibangun pada Pilar 2.',
    ]))->name('ai.bundling');

    Route::get('/ai/ingredients', fn () => redirect()->route('ai.bundling'))->name('ai.ingredients');
    Route::get('/ai/strategy', fn () => redirect()->route('ai.bundling'))->name('ai.strategy');

    Route::get('/ai/chat', fn () => view('coming-soon', [
        'title' => 'AI Business Chatbot',
        'subtitle' => 'Tanya performa menu, omzet, arus kas, dan strategi jualan berbasis data aktual restoran.',
        'icon' => 'chat',
        'description' => 'Screen 6 (AI Business Chatbot dengan tool calling data aktual) akan dibangun pada Pilar 2.',
    ]))->name('ai.chat');

    Route::get('/promotions', fn () => view('coming-soon', [
        'title' => 'Promo & Bundling',
        'subtitle' => 'Kelola promo manual maupun promo hasil persetujuan Asisten AI yang aktif di Kasir.',
        'icon' => 'tag',
        'description' => 'Screen 7 (Promo & Bundling Manager) akan dibangun melengkapi katalog dan Kasir.',
    ]))->name('promotions.index');

    Route::get('/settings', fn () => view('coming-soon', [
        'title' => 'Pengaturan Restoran',
        'subtitle' => 'Ubah profil usaha, alamat outlet, nomor kontak, dan saldo awal kas operasional.',
        'icon' => 'settings',
        'description' => 'Halaman Pengaturan Restoran akan dilengkapi pada tahap operasional berikutnya.',
    ]))->name('settings.index');
});
