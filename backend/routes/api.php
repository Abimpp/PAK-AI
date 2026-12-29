<?php

use App\Http\Controllers\Api\V1\AiExecutionLogController;
use App\Http\Controllers\Api\V1\AiRecommendationController;
use App\Http\Controllers\Api\V1\AiStrategyController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CashTransactionController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ChatSessionController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\IngredientController;
use App\Http\Controllers\Api\V1\PaymentWebhookController;
use App\Http\Controllers\Api\V1\PosCatalogController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ProfitTargetController;
use App\Http\Controllers\Api\V1\PromotionController;
use App\Http\Controllers\Api\V1\RestaurantController;
use App\Http\Controllers\Api\V1\SaleController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::middleware('throttle:api-webhook')->post('/webhooks/midtrans', [PaymentWebhookController::class, 'midtrans'])->name('webhooks.midtrans');

    Route::middleware('throttle:api-auth')->prefix('auth')->name('auth.')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login'])->name('login');
        Route::post('/register', [AuthController::class, 'register'])->name('register');
    });

    Route::middleware(['auth:sanctum', 'throttle:api-general'])->group(function (): void {
        Route::prefix('auth')->name('auth.')->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
            Route::get('/me', [AuthController::class, 'me'])->name('me');
            Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
            Route::put('/password', [AuthController::class, 'updatePassword'])->name('password.update');
        });

        Route::get('/restaurant', [RestaurantController::class, 'show'])->name('restaurant.show');
        Route::put('/restaurant', [RestaurantController::class, 'update'])->name('restaurant.update');
        Route::get('/restaurant/payment-settings', [RestaurantController::class, 'paymentSettings'])->name('restaurant.payment-settings.show');
        Route::match(['put', 'patch', 'post'], '/restaurant/payment-settings', [RestaurantController::class, 'updatePaymentSettings'])->name('restaurant.payment-settings.update');
        Route::post('/restaurant/payment-settings/test-connection', [RestaurantController::class, 'testPaymentGateway'])->name('restaurant.payment-settings.test');

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/pos/catalog', [PosCatalogController::class, 'index'])->name('pos.catalog');

        Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
        Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
        Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
        Route::post('/sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');
        Route::get('/sales/{sale}/payment-status', [SaleController::class, 'paymentStatus'])->name('sales.payment-status');
        Route::post('/sales/{sale}/confirm-payment', [SaleController::class, 'confirmPayment'])->name('sales.confirm-payment');
        Route::post('/sales/{sale}/simulate-payment', [SaleController::class, 'simulatePayment'])->name('sales.simulate-payment');
        Route::post('/sales/{sale}/switch-cash', [SaleController::class, 'switchToCash'])->name('sales.switch-cash');
        Route::post('/sales/{sale}/cancel', [SaleController::class, 'cancel'])->name('sales.cancel');
        Route::post('/sales/{sale}/regenerate-qris', [SaleController::class, 'regenerateQris'])->name('sales.regenerate-qris');

        Route::get('/cash-transactions', [CashTransactionController::class, 'index'])->name('cash-transactions.index');
        Route::post('/cash-transactions', [CashTransactionController::class, 'store'])->name('cash-transactions.store');
        Route::post('/cash-transactions/{cashTransaction}/void', [CashTransactionController::class, 'void'])->name('cash-transactions.void');

        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
        Route::match(['put', 'patch'], '/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::patch('/products/{product}/toggle', [ProductController::class, 'toggleActive'])->name('products.toggle');
        Route::put('/products/{product}/recipes', [ProductController::class, 'updateRecipes'])->name('products.recipes.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::get('/ingredients', [IngredientController::class, 'index'])->name('ingredients.index');
        Route::post('/ingredients', [IngredientController::class, 'store'])->name('ingredients.store');
        Route::get('/ingredients/{ingredient}', [IngredientController::class, 'show'])->name('ingredients.show');
        Route::put('/ingredients/{ingredient}', [IngredientController::class, 'update'])->name('ingredients.update');
        Route::delete('/ingredients/{ingredient}', [IngredientController::class, 'destroy'])->name('ingredients.destroy');
        Route::post('/ingredients/{ingredient}/stock-price', [IngredientController::class, 'updateStockAndPrice'])->name('ingredients.stock-price');
        Route::post('/ingredients/{ingredient}/adjust-stock', [IngredientController::class, 'adjustStock'])->name('ingredients.adjust-stock');

        Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
        Route::post('/promotions', [PromotionController::class, 'store'])->name('promotions.store');
        Route::get('/promotions/{promotion}', [PromotionController::class, 'show'])->name('promotions.show');
        Route::put('/promotions/{promotion}', [PromotionController::class, 'update'])->name('promotions.update');
        Route::patch('/promotions/{promotion}/toggle', [PromotionController::class, 'toggle'])->name('promotions.toggle');
        Route::delete('/promotions/{promotion}', [PromotionController::class, 'destroy'])->name('promotions.destroy');

        Route::get('/profit-targets', [ProfitTargetController::class, 'index'])->name('profit-targets.index');
        Route::post('/profit-targets', [ProfitTargetController::class, 'store'])->name('profit-targets.store');

        Route::prefix('ai')->name('ai.')->group(function (): void {
            Route::get('/recommendations', [AiRecommendationController::class, 'index'])->name('recommendations.index');
            Route::post('/recommendations/{recommendation}/approve', [AiRecommendationController::class, 'approve'])->name('recommendations.approve');
            Route::post('/recommendations/{recommendation}/reject', [AiRecommendationController::class, 'reject'])->name('recommendations.reject');
            Route::post('/ingredients/{recommendation}/apply', [AiRecommendationController::class, 'applyIngredient'])->name('ingredients.apply');

            Route::get('/strategy', [AiStrategyController::class, 'index'])->name('strategy.index');
            Route::post('/strategy/apply-bundle', [AiStrategyController::class, 'applyBundle'])->name('strategy.apply-bundle');
            Route::post('/strategy/apply-price/{product}', [AiStrategyController::class, 'applyPrice'])->name('strategy.apply-price');

            Route::get('/execution-logs', [AiExecutionLogController::class, 'index'])->name('execution-logs.index');

            Route::middleware('throttle:api-ai')->group(function (): void {
                Route::post('/bundling/generate', [AiRecommendationController::class, 'generateBundling'])->name('bundling.generate');
                Route::post('/ingredients/analyze', [AiRecommendationController::class, 'analyzeIngredients'])->name('ingredients.analyze');
            });
        });

        Route::get('/chat-sessions', [ChatSessionController::class, 'index'])->name('chat-sessions.index');
        Route::post('/chat-sessions', [ChatSessionController::class, 'store'])->name('chat-sessions.store');
        Route::delete('/chat-sessions/{session}', [ChatSessionController::class, 'destroy'])->name('chat-sessions.destroy');
        Route::get('/chat-sessions/{session}/messages', [ChatSessionController::class, 'messages'])->name('chat-sessions.messages');

        Route::middleware('throttle:api-ai')->group(function (): void {
            Route::post('/chat-sessions/{session}/messages', [ChatSessionController::class, 'sendMessage'])->name('chat-sessions.messages.store');
            Route::post('/chat/queue-bundle', [ChatSessionController::class, 'queueBundle'])->name('chat.queue-bundle');
        });
    });
});
