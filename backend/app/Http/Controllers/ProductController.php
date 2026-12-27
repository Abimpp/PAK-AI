<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Recipe;
use App\Services\Catalog\HppCalculatorService;
use App\Services\Catalog\InventoryService;
use App\Support\ActiveRestaurantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
        public HppCalculatorService $hppCalculator,
        public InventoryService $inventoryService,
    ) {}

    public function index(Request $request): View
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $q = trim((string) $request->query('q', ''));
        $categoryFilter = (string) $request->query('category', 'all');
        $openRecipeId = (string) $request->query('recipe', '');

        $categories = Category::forRestaurant($restaurant)
            ->withCount('products')
            ->orderBy('name')
            ->get();

        $productsQuery = Product::forRestaurant($restaurant)
            ->with(['category:id,name', 'recipes.ingredient'])
            ->orderBy('name');

        if ($categoryFilter !== 'all' && $categoryFilter !== '') {
            $productsQuery->where('category_id', $categoryFilter);
        }

        if ($q !== '') {
            $productsQuery->where('name', 'like', '%'.$q.'%');
        }

        $products = $productsQuery->get();
        $hppMap = $this->hppCalculator->calculateForCollection($products);

        // Deteksi lonjakan harga bahan untuk indikator di slide-over drawer resep
        $alerts = $this->inventoryService->getAlerts($restaurant);
        $spikeByIngredient = collect($alerts['price_spikes'])->keyBy('ingredient_id');

        $ingredients = Ingredient::forRestaurant($restaurant)
            ->orderBy('name')
            ->get(['id', 'name', 'unit', 'current_price', 'waste_rate'])
            ->map(function (Ingredient $ing) use ($spikeByIngredient): array {
                $spike = $spikeByIngredient->get($ing->id);
                $effectivePrice = HppCalculatorService::effectiveUnitPrice((float) $ing->current_price, (float) $ing->waste_rate);

                return [
                    'id' => $ing->id,
                    'name' => $ing->name,
                    'unit' => $ing->unit,
                    'current_price' => (float) $ing->current_price,
                    'waste_rate' => (float) $ing->waste_rate,
                    'effective_unit_price' => round($effectivePrice, 4),
                    'spike_ratio' => $spike ? (float) $spike['change_ratio'] : null,
                ];
            })
            ->values()
            ->all();

        $productPayloads = $products->mapWithKeys(function (Product $product) use ($hppMap, $spikeByIngredient): array {
            $hpp = $hppMap[$product->id];
            $recipeItems = array_map(function (array $item) use ($spikeByIngredient): array {
                $spike = $spikeByIngredient->get($item['ingredient_id']);
                $item['spike_ratio'] = $spike ? (float) $spike['change_ratio'] : null;

                return $item;
            }, $hpp['items']);

            return [
                $product->id => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'category_id' => $product->category_id,
                    'category_name' => $product->category?->name ?? 'Tanpa Kategori',
                    'description' => $product->description,
                    'image_url' => $product->image_url,
                    'selling_price' => (float) $product->selling_price,
                    'packaging_cost' => (float) $product->packaging_cost,
                    'batch_portions' => (int) $product->batch_portions,
                    'labor_cost' => (float) $product->labor_cost,
                    'overhead_cost' => (float) $product->overhead_cost,
                    'fixed_cost_monthly' => (float) $product->fixed_cost_monthly,
                    'target_margin_percent' => round((float) $product->target_margin * 100, 1),
                    'is_active' => (bool) $product->is_active,
                    'hpp' => $hpp['hpp'],
                    'profit_per_portion' => $hpp['profit_per_portion'],
                    'margin' => $hpp['margin'],
                    'markup' => $hpp['markup'],
                    'suggested_price' => $hpp['suggested_price'],
                    'break_even_portions' => $hpp['break_even_portions'],
                    'is_below_target' => $hpp['is_below_target'],
                    'recipes' => $recipeItems,
                    'update_url' => route('products.update', $product),
                    'destroy_url' => route('products.destroy', $product),
                    'recipes_url' => route('products.recipes.update', $product),
                ],
            ];
        })->all();

        return view('products.index', [
            'restaurant' => $restaurant,
            'categories' => $categories,
            'products' => $products,
            'hppMap' => $hppMap,
            'productPayloads' => $productPayloads,
            'ingredients' => $ingredients,
            'q' => $q,
            'categoryFilter' => $categoryFilter,
            'openRecipeId' => $openRecipeId,
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $data = $request->validated();

        $categoryExists = Category::forRestaurant($restaurant)
            ->whereKey($data['category_id'])
            ->exists();

        if (! $categoryExists) {
            return back()->withInput()->withErrors(['category_id' => 'Kategori tidak valid untuk restoran Anda.']);
        }

        $imageUrl = null;
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('products', 'public');
            $imageUrl = Storage::disk('public')->url($path);
        }

        $product = Product::create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $data['category_id'],
            'name' => trim((string) $data['name']),
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'image_url' => $imageUrl,
            'selling_price' => round((float) $data['selling_price'], 2),
            'packaging_cost' => round((float) ($data['packaging_cost'] ?? 0), 2),
            'batch_portions' => max(1, (int) ($data['batch_portions'] ?? 1)),
            'labor_cost' => round((float) ($data['labor_cost'] ?? 0), 2),
            'overhead_cost' => round((float) ($data['overhead_cost'] ?? 0), 2),
            'fixed_cost_monthly' => round((float) ($data['fixed_cost_monthly'] ?? 0), 2),
            'target_margin' => round(((float) ($data['target_margin_percent'] ?? 35)) / 100, 4),
            'is_active' => true,
        ]);

        return redirect()
            ->route('products.index', ['recipe' => $product->id])
            ->with('status', "Produk \"{$product->name}\" berhasil ditambahkan. Silakan atur komposisi resepnya.");
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($product->restaurant_id === $restaurant->id, 403);

        $data = $request->validated();

        $categoryExists = Category::forRestaurant($restaurant)
            ->whereKey($data['category_id'])
            ->exists();

        if (! $categoryExists) {
            return back()->withErrors(['category_id' => 'Kategori tidak valid untuk restoran Anda.']);
        }

        $payload = [
            'category_id' => $data['category_id'],
            'name' => trim((string) $data['name']),
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'selling_price' => round((float) $data['selling_price'], 2),
            'packaging_cost' => round((float) ($data['packaging_cost'] ?? 0), 2),
            'batch_portions' => max(1, (int) ($data['batch_portions'] ?? 1)),
            'labor_cost' => round((float) ($data['labor_cost'] ?? 0), 2),
            'overhead_cost' => round((float) ($data['overhead_cost'] ?? 0), 2),
            'fixed_cost_monthly' => round((float) ($data['fixed_cost_monthly'] ?? 0), 2),
            'target_margin' => round(((float) ($data['target_margin_percent'] ?? 35)) / 100, 4),
        ];

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('products', 'public');
            $payload['image_url'] = Storage::disk('public')->url($path);
        }

        $product->update($payload);

        return redirect()
            ->route('products.index')
            ->with('status', "Produk \"{$product->name}\" berhasil diperbarui.");
    }

    public function toggleActive(Request $request, Product $product): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($product->restaurant_id === $restaurant->id, 403);

        $product->update(['is_active' => ! $product->is_active]);

        $stateLabel = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('products.index', array_filter($request->only(['q', 'category'])))
            ->with('status', "Produk \"{$product->name}\" berhasil {$stateLabel}.");
    }

    public function updateRecipes(Request $request, Product $product): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($product->restaurant_id === $restaurant->id, 403);

        $validated = $request->validate([
            'recipes' => ['nullable', 'array'],
            'recipes.*.ingredient_id' => ['required_with:recipes', 'uuid'],
            'recipes.*.quantity' => ['required_with:recipes', 'numeric', 'gt:0'],
        ], [
            'recipes.*.quantity.gt' => 'Takaran bahan resep harus lebih dari 0.',
        ]);

        $rawRows = $validated['recipes'] ?? [];
        $merged = [];
        foreach ($rawRows as $row) {
            $ingId = (string) ($row['ingredient_id'] ?? '');
            $qty = (float) ($row['quantity'] ?? 0);
            if ($ingId === '' || $qty <= 0) {
                continue;
            }
            $merged[$ingId] = round(($merged[$ingId] ?? 0.0) + $qty, 3);
        }

        // Validasi semua ingredient milik restoran aktif (multi-tenant guard)
        if ($merged !== []) {
            $validIds = Ingredient::forRestaurant($restaurant)
                ->whereIn('id', array_keys($merged))
                ->pluck('id')
                ->all();

            if (count($validIds) !== count($merged)) {
                return back()->withErrors(['recipes' => 'Salah satu bahan baku tidak ditemukan pada restoran Anda.']);
            }
        }

        DB::transaction(function () use ($product, $merged): void {
            Recipe::where('product_id', $product->id)->delete();

            foreach ($merged as $ingredientId => $qty) {
                Recipe::create([
                    'product_id' => $product->id,
                    'ingredient_id' => $ingredientId,
                    'quantity' => $qty,
                ]);
            }
        });

        return redirect()
            ->route('products.index', ['recipe' => $product->id])
            ->with('status', "Komposisi resep \"{$product->name}\" berhasil diperbarui dan HPP telah dihitung ulang.");
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($product->restaurant_id === $restaurant->id, 403);

        $name = $product->name;
        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('status', "Produk \"{$name}\" berhasil dihapus.");
    }
}
