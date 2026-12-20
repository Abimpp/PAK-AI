<?php
use App\Http\Controllers\CuanJujurController as C;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/cuanjujur', [C::class, 'index']);
    Route::post('/cuanjujur/menus', [C::class, 'storeMenu']);
    Route::post('/cuanjujur/menus/{id}/photo', [C::class, 'updateMenuPhoto']);
    Route::post('/cuanjujur/menus/{id}/delete', [C::class, 'deleteMenu']);
    Route::post('/cuanjujur/menus/from-suggestion', [C::class, 'storeSuggestedMenu']);
    Route::get('/cuanjujur/recipes/search', [C::class, 'searchRecipeReferences']);
    Route::post('/cuanjujur/recipes/import', [C::class, 'importRecipes']);
    Route::post('/cuanjujur/menus/{id}', [C::class, 'updateMenu']);
    Route::post('/cuanjujur/ingredients', [C::class, 'storeIngredient']);
    Route::post('/cuanjujur/ingredients/{id}/brand', [C::class, 'updateIngredientBrand']);
    Route::post('/cuanjujur/alternatives', [C::class, 'storeAlternative']);
    Route::post('/cuanjujur/alternatives/{id}/delete', [C::class, 'deleteAlternative']);
    Route::post('/cuanjujur/price', [C::class, 'updatePrice'])->middleware('throttle:5,1');
    Route::post('/cuanjujur/proposals/{id}', [C::class, 'decide']);
    Route::post('/cuanjujur/chat', [C::class, 'chat'])->middleware('throttle:15,1');
    Route::post('/cuanjujur/chat/stream', [C::class, 'chatStream'])->middleware('throttle:15,1');
    Route::post('/cuanjujur/chat/{id}/feedback', [C::class, 'chatFeedback']);
    Route::post('/cuanjujur/chat/clear', [C::class, 'clearChat']);
    Route::post('/cuanjujur/cash', [C::class, 'storeCash']);
    Route::post('/cuanjujur/cash/{id}/void', [C::class, 'voidCash']);
    Route::post('/cuanjujur/sales', [C::class, 'storeSale']);
    Route::post('/cuanjujur/sales/{id}/void', [C::class, 'voidSale']);
    Route::post('/cuanjujur/profit-target', [C::class, 'storeProfitTarget']);
    Route::get('/cuanjujur/export/{type}', [C::class, 'exportCsv']);
    Route::post('/cuanjujur/simulate', [C::class, 'simulateIngredients']);
    Route::post('/cuanjujur/simulate/ai', [C::class, 'simulateWithAi'])->middleware('throttle:15,1');
    Route::post('/cuanjujur/bundles', [C::class, 'storeBundle']);
});
