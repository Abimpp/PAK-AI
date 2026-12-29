<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\AdjustIngredientStockRequest;
use App\Http\Requests\Api\V1\UpdateIngredientStockPriceRequest;
use App\Http\Requests\StoreIngredientRequest;
use App\Http\Requests\UpdateIngredientRequest;
use App\Http\Resources\Api\V1\IngredientResource;
use App\Models\Ingredient;
use App\Models\IngredientPriceHistory;
use App\Services\Catalog\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class IngredientController extends ApiController
{
    public function __construct(
        public InventoryService $inventoryService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $alerts = $this->inventoryService->getAlerts($restaurant);
        $filter = (string) $request->query('filter', 'all');
        $q = trim((string) $request->query('q', ''));

        $allIngredients = Ingredient::forRestaurant($restaurant)
            ->with([
                'priceHistories' => fn ($query) => $query->orderByDesc('recorded_at')->limit(12),
                'recipes.product:id,name',
            ])
            ->orderBy('name')
            ->get();

        $alertIds = collect($alerts['low_stock'])->pluck('ingredient_id')
            ->merge(collect($alerts['price_spikes'])->pluck('ingredient_id'))
            ->unique()
            ->all();

        $filtered = $allIngredients->filter(function (Ingredient $ing) use ($filter, $q, $alertIds): bool {
            if ($filter === 'alerts' && ! in_array($ing->id, $alertIds, true)) {
                return false;
            }
            if ($q !== '') {
                $needle = mb_strtolower($q);
                $haystack = mb_strtolower($ing->name.' '.($ing->brand ?? ''));
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        return $this->ok(
            IngredientResource::collection($filtered)->resolve($request),
            'Daftar bahan baku berhasil dimuat.',
            ['alerts' => $alerts],
        );
    }

    public function store(StoreIngredientRequest $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $data = $request->validated();

        $baseUnit = (string) $data['unit'];
        $inputUnit = (string) ($data['input_unit'] ?: $baseUnit);

        try {
            $stockConv = InventoryService::convertToBaseUnit((float) $data['stock'], $inputUnit, $baseUnit);
            $minConv = InventoryService::convertToBaseUnit((float) $data['minimum_stock'], $inputUnit, $baseUnit);
            $basePrice = InventoryService::convertUnitPriceToBase((float) $data['current_price'], $inputUnit, $baseUnit);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['input_unit' => $e->getMessage()]);
        }

        $ingredient = DB::transaction(function () use ($restaurant, $data, $baseUnit, $stockConv, $minConv, $basePrice): Ingredient {
            $ing = Ingredient::create([
                'restaurant_id' => $restaurant->id,
                'name' => trim((string) $data['name']),
                'brand' => trim((string) ($data['brand'] ?? '')) ?: null,
                'unit' => $baseUnit,
                'stock' => $stockConv['quantity'],
                'minimum_stock' => $minConv['quantity'],
                'current_price' => $basePrice,
                'waste_rate' => round(((float) ($data['waste_rate_percent'] ?? 0)) / 100, 4),
                'quality_score' => round((float) ($data['quality_score'] ?? 8.0), 2),
            ]);

            IngredientPriceHistory::create([
                'ingredient_id' => $ing->id,
                'old_price' => null,
                'price' => $basePrice,
                'recorded_at' => now(),
            ]);

            return $ing;
        });

        $ingredient->load([
            'priceHistories' => fn ($query) => $query->orderByDesc('recorded_at')->limit(12),
            'recipes.product:id,name',
        ]);

        return $this->created(
            new IngredientResource($ingredient),
            "Bahan baku \"{$ingredient->name}\" berhasil ditambahkan.",
        );
    }

    public function show(Request $request, Ingredient $ingredient): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($ingredient, $restaurant);

        $ingredient->load([
            'priceHistories' => fn ($query) => $query->orderByDesc('recorded_at')->limit(12),
            'recipes.product:id,name',
        ]);

        return $this->ok(new IngredientResource($ingredient), 'Detail bahan baku berhasil dimuat.');
    }

    public function update(UpdateIngredientRequest $request, Ingredient $ingredient): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($ingredient, $restaurant);

        $data = $request->validated();
        $minUnit = (string) ($data['minimum_unit'] ?: $ingredient->unit);

        try {
            $minConv = InventoryService::convertToBaseUnit((float) $data['minimum_stock'], $minUnit, $ingredient->unit);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['minimum_unit' => $e->getMessage()]);
        }

        $ingredient->update([
            'name' => trim((string) $data['name']),
            'brand' => trim((string) ($data['brand'] ?? '')) ?: null,
            'minimum_stock' => $minConv['quantity'],
            'waste_rate' => round(((float) ($data['waste_rate_percent'] ?? 0)) / 100, 4),
            'quality_score' => round((float) ($data['quality_score'] ?? 8.0), 2),
        ]);

        $ingredient->refresh()->load([
            'priceHistories' => fn ($query) => $query->orderByDesc('recorded_at')->limit(12),
            'recipes.product:id,name',
        ]);

        return $this->ok(
            new IngredientResource($ingredient),
            "Profil bahan \"{$ingredient->name}\" berhasil diperbarui.",
        );
    }

    public function updateStockAndPrice(UpdateIngredientStockPriceRequest $request, Ingredient $ingredient): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($ingredient, $restaurant);

        $validated = $request->validated();
        $stockDelta = isset($validated['stock_delta']) && $validated['stock_delta'] !== ''
            ? (float) $validated['stock_delta']
            : null;
        $newPrice = isset($validated['new_price']) && $validated['new_price'] !== ''
            ? (float) $validated['new_price']
            : null;

        if ($stockDelta === null && $newPrice === null) {
            throw ValidationException::withMessages([
                'stock_delta' => 'Isi perubahan stok atau harga terbaru minimal salah satu.',
            ]);
        }

        try {
            $updated = $this->inventoryService->updateStockAndPrice(
                $ingredient,
                stockDelta: $stockDelta,
                newBaseUnitPrice: $newPrice,
                inputUnit: ($validated['input_unit'] ?? null) ?: $ingredient->unit,
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['input_unit' => $e->getMessage()]);
        }

        $updated->load([
            'priceHistories' => fn ($query) => $query->orderByDesc('recorded_at')->limit(12),
            'recipes.product:id,name',
        ]);

        return $this->ok(
            new IngredientResource($updated),
            "Stok & harga \"{$updated->name}\" berhasil diperbarui.",
        );
    }

    public function adjustStock(AdjustIngredientStockRequest $request, Ingredient $ingredient): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($ingredient, $restaurant);

        $validated = $request->validated();

        try {
            $updated = $this->inventoryService->adjustPhysicalStock(
                $ingredient,
                (float) $validated['actual_stock'],
                ($validated['input_unit'] ?? null) ?: $ingredient->unit,
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['input_unit' => $e->getMessage()]);
        }

        $updated->load([
            'priceHistories' => fn ($query) => $query->orderByDesc('recorded_at')->limit(12),
            'recipes.product:id,name',
        ]);

        return $this->ok(
            new IngredientResource($updated),
            "Koreksi stok fisik \"{$updated->name}\" berhasil disimpan.",
        );
    }

    public function destroy(Request $request, Ingredient $ingredient): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($ingredient, $restaurant);

        if ($ingredient->recipes()->exists()) {
            throw ValidationException::withMessages([
                'ingredient' => "Bahan \"{$ingredient->name}\" masih digunakan dalam resep menu. Hapus dari resep terlebih dahulu.",
            ]);
        }

        $ingredient->delete();

        return $this->ok(null, 'Bahan baku berhasil dihapus.');
    }
}
