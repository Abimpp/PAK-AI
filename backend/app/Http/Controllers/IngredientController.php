<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIngredientRequest;
use App\Http\Requests\UpdateIngredientRequest;
use App\Models\Ingredient;
use App\Models\IngredientPriceHistory;
use App\Services\Catalog\InventoryService;
use App\Support\ActiveRestaurantContext;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class IngredientController extends Controller
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
        public InventoryService $inventoryService,
    ) {}

    public function index(Request $request): View
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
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

        // Prioritaskan bahan bermasalah di urutan atas agar langsung terlihat oleh Owner
        $rows = $filtered->map(fn (Ingredient $ing): array => $this->serializeIngredient($ing))->values()->all();

        $selectedId = (string) $request->query('selected', '');
        $selectedExists = collect($rows)->contains(fn (array $row): bool => $row['id'] === $selectedId);
        if (! $selectedExists) {
            $firstAlert = collect($rows)->first(fn (array $row): bool => $row['is_low_stock'] || $row['is_price_spike']);
            $selectedId = $firstAlert['id'] ?? ($rows[0]['id'] ?? '');
        }

        $payloads = collect($rows)->keyBy('id')->all();

        return view('ingredients.index', [
            'restaurant' => $restaurant,
            'rows' => $rows,
            'payloads' => $payloads,
            'selectedId' => $selectedId,
            'alerts' => $alerts,
            'filter' => $filter,
            'q' => $q,
        ]);
    }

    public function store(StoreIngredientRequest $request): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $data = $request->validated();

        $baseUnit = (string) $data['unit'];
        $inputUnit = (string) ($data['input_unit'] ?: $baseUnit);

        try {
            $stockConv = InventoryService::convertToBaseUnit((float) $data['stock'], $inputUnit, $baseUnit);
            $minConv = InventoryService::convertToBaseUnit((float) $data['minimum_stock'], $inputUnit, $baseUnit);
            $basePrice = InventoryService::convertUnitPriceToBase((float) $data['current_price'], $inputUnit, $baseUnit);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['input_unit' => $e->getMessage()]);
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

        return redirect()
            ->route('ingredients.index', ['selected' => $ingredient->id])
            ->with('status', "Bahan baku \"{$ingredient->name}\" berhasil ditambahkan.");
    }

    public function update(UpdateIngredientRequest $request, Ingredient $ingredient): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($ingredient->restaurant_id === $restaurant->id, 403);

        $data = $request->validated();
        $minUnit = (string) ($data['minimum_unit'] ?: $ingredient->unit);

        try {
            $minConv = InventoryService::convertToBaseUnit((float) $data['minimum_stock'], $minUnit, $ingredient->unit);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['minimum_unit' => $e->getMessage()]);
        }

        $ingredient->update([
            'name' => trim((string) $data['name']),
            'brand' => trim((string) ($data['brand'] ?? '')) ?: null,
            'minimum_stock' => $minConv['quantity'],
            'waste_rate' => round(((float) ($data['waste_rate_percent'] ?? 0)) / 100, 4),
            'quality_score' => round((float) ($data['quality_score'] ?? 8.0), 2),
        ]);

        return redirect()
            ->route('ingredients.index', ['selected' => $ingredient->id])
            ->with('status', "Profil bahan \"{$ingredient->name}\" berhasil diperbarui.");
    }

    public function updateStockAndPrice(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($ingredient->restaurant_id === $restaurant->id, 403);

        $validated = $request->validate([
            'stock_delta' => ['nullable', 'numeric'],
            'new_price' => ['nullable', 'numeric', 'gt:0'],
            'input_unit' => ['nullable', 'string', 'max:20'],
        ], [
            'new_price.gt' => 'Harga baru harus lebih dari Rp 0.',
        ]);

        $stockDelta = isset($validated['stock_delta']) && $validated['stock_delta'] !== ''
            ? (float) $validated['stock_delta']
            : null;
        $newPrice = isset($validated['new_price']) && $validated['new_price'] !== ''
            ? (float) $validated['new_price']
            : null;

        if ($stockDelta === null && $newPrice === null) {
            return back()->withErrors(['stock_delta' => 'Isi perubahan stok atau harga terbaru minimal salah satu.']);
        }

        try {
            $this->inventoryService->updateStockAndPrice(
                $ingredient,
                stockDelta: $stockDelta,
                newBaseUnitPrice: $newPrice,
                inputUnit: $validated['input_unit'] ?: $ingredient->unit,
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['input_unit' => $e->getMessage()]);
        }

        return redirect()
            ->route('ingredients.index', ['selected' => $ingredient->id])
            ->with('status', "Stok & harga \"{$ingredient->name}\" berhasil diperbarui.");
    }

    public function adjustStock(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($ingredient->restaurant_id === $restaurant->id, 403);

        $validated = $request->validate([
            'actual_stock' => ['required', 'numeric', 'min:0'],
            'input_unit' => ['nullable', 'string', 'max:20'],
        ], [
            'actual_stock.required' => 'Stok fisik aktual wajib diisi.',
            'actual_stock.min' => 'Stok fisik tidak boleh kurang dari 0.',
        ]);

        try {
            $this->inventoryService->adjustPhysicalStock(
                $ingredient,
                (float) $validated['actual_stock'],
                $validated['input_unit'] ?: $ingredient->unit,
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['input_unit' => $e->getMessage()]);
        }

        return redirect()
            ->route('ingredients.index', ['selected' => $ingredient->id])
            ->with('status', "Koreksi stok fisik (stock opname) \"{$ingredient->name}\" berhasil disimpan.");
    }

    public function destroy(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($ingredient->restaurant_id === $restaurant->id, 403);

        if ($ingredient->recipes()->exists()) {
            return redirect()
                ->route('ingredients.index', ['selected' => $ingredient->id])
                ->withErrors(['ingredient' => "Bahan \"{$ingredient->name}\" masih digunakan dalam resep menu. Hapus dari resep terlebih dahulu."]);
        }

        $name = $ingredient->name;
        $ingredient->delete();

        return redirect()
            ->route('ingredients.index')
            ->with('status', "Bahan baku \"{$name}\" berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeIngredient(Ingredient $ing): array
    {
        [$priceMultiplier, $priceUnitLabel, $unitFullLabel] = match (mb_strtolower($ing->unit)) {
            'gram' => [1000.0, 'kg', 'Kilogram'],
            'ml' => [1000.0, 'L', 'Liter'],
            default => [1.0, $ing->unit, ucfirst($ing->unit)],
        };

        $stock = (float) $ing->stock;
        $minStock = (float) $ing->minimum_stock;
        $isLow = $ing->isLowStock();
        $isCritical = $isLow && $minStock > 0 && $stock <= ($minStock * 0.5);

        $barRatio = $minStock > 0 ? min(100, max(6, (int) round(($stock / ($minStock * 2)) * 100))) : 100;
        if ($stock <= 0) {
            $barRatio = 4;
        }

        $latestHistory = $ing->priceHistories->first();
        $previousPrice = $latestHistory?->old_price !== null
            ? (float) $latestHistory->old_price
            : ($ing->priceHistories->get(1)?->price !== null ? (float) $ing->priceHistories->get(1)->price : null);

        $changeRatio = ($previousPrice !== null && $previousPrice > 0)
            ? round(((float) $ing->current_price - $previousPrice) / $previousPrice, 4)
            : 0.0;

        $spikeThreshold = (float) config('serbai.ai.price_spike_threshold', 0.15);
        $isPriceSpike = $changeRatio >= $spikeThreshold;

        $chronological = $ing->priceHistories->sortBy('recorded_at')->values();
        $chartLabels = [];
        $chartPrices = [];
        foreach ($chronological as $h) {
            $chartLabels[] = Format::dateShort($h->recorded_at);
            $chartPrices[] = round((float) $h->price * $priceMultiplier, 0);
        }
        if ($chartLabels === []) {
            $chartLabels[] = Format::dateShort(now('Asia/Jakarta'));
            $chartPrices[] = round((float) $ing->current_price * $priceMultiplier, 0);
        }

        $historyRows = $ing->priceHistories->take(5)->map(fn (IngredientPriceHistory $h): array => [
            'date' => Format::dateShort($h->recorded_at),
            'price_display' => Format::rupiah((float) $h->price * $priceMultiplier).' / '.$priceUnitLabel,
        ])->values()->all();

        $affectedProducts = $ing->recipes
            ->pluck('product.name')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $stockStatusLabel = 'Stok Aman';
        $stockStatusVariant = 'success';
        if ($isCritical) {
            $stockStatusLabel = 'Stok Kritis ('.Format::quantity($stock, $ing->unit).' / '.Format::quantity($minStock, $ing->unit).')';
            $stockStatusVariant = 'danger';
        } elseif ($isLow) {
            $stockStatusLabel = 'Stok Menipis ('.Format::quantity($stock, $ing->unit).' / '.Format::quantity($minStock, $ing->unit).')';
            $stockStatusVariant = 'warning';
        }

        return [
            'id' => $ing->id,
            'name' => $ing->name,
            'brand' => $ing->brand,
            'unit' => $ing->unit,
            'unit_full_label' => $unitFullLabel,
            'price_unit_label' => $priceUnitLabel,
            'price_multiplier' => $priceMultiplier,
            'stock' => $stock,
            'stock_display' => Format::quantity($stock, $ing->unit),
            'minimum_stock' => $minStock,
            'minimum_stock_display' => Format::quantity($minStock, $ing->unit),
            'minimum_stock_in_display_unit' => round($minStock / $priceMultiplier, 3),
            'stock_in_display_unit' => round($stock / $priceMultiplier, 3),
            'current_price_display' => Format::rupiah((float) $ing->current_price * $priceMultiplier).' / '.$priceUnitLabel,
            'current_price_in_display_unit' => round((float) $ing->current_price * $priceMultiplier, 0),
            'waste_rate_percent' => round((float) $ing->waste_rate * 100, 1),
            'quality_score' => (float) $ing->quality_score,
            'bar_ratio' => $barRatio,
            'is_low_stock' => $isLow,
            'is_critical' => $isCritical,
            'stock_status_label' => $stockStatusLabel,
            'stock_status_variant' => $stockStatusVariant,
            'change_ratio' => $changeRatio,
            'change_percent_label' => abs($changeRatio) < 0.005
                ? '0%'
                : ($changeRatio > 0 ? '+'.Format::percent($changeRatio, 0) : '-'.Format::percent(abs($changeRatio), 0)),
            'is_price_spike' => $isPriceSpike,
            'chart_labels' => $chartLabels,
            'chart_prices' => $chartPrices,
            'history_rows' => $historyRows,
            'affected_products_count' => count($affectedProducts),
            'affected_products' => $affectedProducts,
            'stock_price_url' => route('ingredients.stock-price', $ing),
            'adjust_stock_url' => route('ingredients.adjust-stock', $ing),
            'update_url' => route('ingredients.update', $ing),
            'destroy_url' => route('ingredients.destroy', $ing),
        ];
    }
}
