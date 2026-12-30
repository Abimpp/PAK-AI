<?php

use App\Http\Controllers\AiBundlingController;
use App\Http\Controllers\AiChatController;
use App\Http\Controllers\AiIngredientController;
use App\Http\Controllers\AiStrategyController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashflowController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\SettingsController;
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
    Route::get('/pos/sales/{sale}/payment-status', [PosController::class, 'paymentStatus'])->name('pos.sales.payment-status');
    Route::post('/pos/sales/{sale}/confirm', [PosController::class, 'confirmPayment'])->name('pos.sales.confirm');
    Route::post('/pos/sales/{sale}/simulate-paid', [PosController::class, 'simulatePaid'])->name('pos.sales.simulate-paid');
    Route::post('/pos/sales/{sale}/switch-cash', [PosController::class, 'switchToCash'])->name('pos.sales.switch-cash');
    Route::post('/pos/sales/{sale}/cancel', [PosController::class, 'cancelPending'])->name('pos.sales.cancel');
    Route::post('/pos/sales/{sale}/regenerate-qris', [PosController::class, 'regenerateQris'])->name('pos.sales.regenerate-qris');

    // Screen 3A — Riwayat Transaksi Penjualan
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export');
    Route::post('/transactions/{sale}/void', [TransactionController::class, 'void'])->name('transactions.void');

    // Screen 3B — Buku Arus Kas (Masuk & Keluar)
    Route::get('/cashflow', [CashflowController::class, 'index'])->name('cashflow.index');
    Route::post('/cashflow', [CashflowController::class, 'store'])->name('cashflow.store');
    Route::get('/cashflow/export', [CashflowController::class, 'export'])->name('cashflow.export');
    Route::post('/cashflow/{cashTransaction}/void', [CashflowController::class, 'void'])->name('cashflow.void');

    // Screen 4A — Produk, Kategori & Resep Menu
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::patch('/products/{product}/toggle', [ProductController::class, 'toggleActive'])->name('products.toggle');
    Route::put('/products/{product}/recipes', [ProductController::class, 'updateRecipes'])->name('products.recipes.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // Screen 4B — Stok Bahan Baku & Riwayat Harga
    Route::get('/ingredients', [IngredientController::class, 'index'])->name('ingredients.index');
    Route::post('/ingredients', [IngredientController::class, 'store'])->name('ingredients.store');
    Route::put('/ingredients/{ingredient}', [IngredientController::class, 'update'])->name('ingredients.update');
    Route::post('/ingredients/{ingredient}/stock-price', [IngredientController::class, 'updateStockAndPrice'])->name('ingredients.stock-price');
    Route::post('/ingredients/{ingredient}/adjust-stock', [IngredientController::class, 'adjustStock'])->name('ingredients.adjust-stock');
    Route::delete('/ingredients/{ingredient}', [IngredientController::class, 'destroy'])->name('ingredients.destroy');

    // Screen 5A — Asisten AI: Rekomendasi Bundling Otomatis (Maks. 5 Pending)
    Route::get('/ai/bundling', [AiBundlingController::class, 'index'])->name('ai.bundling');
    Route::post('/ai/bundling/generate', [AiBundlingController::class, 'generate'])->name('ai.bundling.generate');
    Route::post('/ai/recommendations/{recommendation}/approve', [AiBundlingController::class, 'approve'])->name('ai.recommendations.approve');
    Route::post('/ai/recommendations/{recommendation}/reject', [AiBundlingController::class, 'reject'])->name('ai.recommendations.reject');

    // Screen 5B — Asisten AI: Alternatif Bahan Baku & Simulasi Skor 0–100
    Route::get('/ai/ingredients', [AiIngredientController::class, 'index'])->name('ai.ingredients');
    Route::post('/ai/ingredients/analyze', [AiIngredientController::class, 'analyze'])->name('ai.ingredients.analyze');
    Route::post('/ai/ingredients/{recommendation}/apply', [AiIngredientController::class, 'apply'])->name('ai.ingredients.apply');
    Route::post('/ai/ingredients/{recommendation}/reject', [AiIngredientController::class, 'reject'])->name('ai.ingredients.reject');

    // Screen 5C — Asisten AI: Strategi Penjualan, Target Profit, Decoy & Harga Saran
    Route::get('/ai/strategy', [AiStrategyController::class, 'index'])->name('ai.strategy');
    Route::post('/ai/strategy/target', [AiStrategyController::class, 'saveTarget'])->name('ai.strategy.target');
    Route::post('/ai/strategy/apply-bundle', [AiStrategyController::class, 'applyBundle'])->name('ai.strategy.apply-bundle');
    Route::post('/ai/strategy/apply-price/{product}', [AiStrategyController::class, 'applyPrice'])->name('ai.strategy.apply-price');

    // Screen 6 — AI Business Chatbot
    Route::get('/ai/chat', [AiChatController::class, 'index'])->name('ai.chat');
    Route::post('/ai/chat/sessions', [AiChatController::class, 'createSession'])->name('ai.chat.sessions.store');
    Route::delete('/ai/chat/sessions/{session}', [AiChatController::class, 'deleteSession'])->name('ai.chat.sessions.destroy');
    Route::post('/ai/chat/sessions/{session}/messages', [AiChatController::class, 'sendMessage'])->name('ai.chat.messages.store');
    Route::post('/ai/chat/queue-bundle', [AiChatController::class, 'queueBundle'])->name('ai.chat.queue-bundle');

    // Screen 7 — Promo & Bundling Produk
    Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
    Route::post('/promotions', [PromotionController::class, 'store'])->name('promotions.store');
    Route::put('/promotions/{promotion}', [PromotionController::class, 'update'])->name('promotions.update');
    Route::patch('/promotions/{promotion}/toggle', [PromotionController::class, 'toggle'])->name('promotions.toggle');
    Route::delete('/promotions/{promotion}', [PromotionController::class, 'destroy'])->name('promotions.destroy');

    // Pengaturan Restoran & Akun Pemilik
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/restaurant', [SettingsController::class, 'updateRestaurant'])->name('settings.restaurant.update');
    Route::put('/settings/payment', [SettingsController::class, 'updatePayment'])->name('settings.payment.update');
    Route::post('/settings/payment/test-connection', [SettingsController::class, 'testPaymentGateway'])->name('settings.payment.test');
    Route::post('/settings/payment/validate-qris', [SettingsController::class, 'validateQrisPayload'])->name('settings.payment.validate-qris');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password.update');
});
