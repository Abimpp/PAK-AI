<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\UpdateProductRecipesRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\Api\V1\ProductResource;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Recipe;
use App\Services\Catalog\HppCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductController extends ApiController
{
    public function __construct(
        public HppCalculatorService $hppCalculator,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $q = trim((string) $request->query('q', ''));
        $categoryId = trim((string) $request->query('category_id', ''));
        $isActiveParam = $request->query('is_active');

        $query = Product::forRestaurant($restaurant)
            ->with(['category:id,name', 'recipes.ingredient'])
            ->orderBy('name');

        if ($categoryId !== '' && $categoryId !== 'all') {
            $query->where('category_id', $categoryId);
        }

        if ($q !== '') {
            $query->where('name', 'like', '%'.$q.'%');
        }

        if ($isActiveParam !== null && $isActiveParam !== '') {
            $boolVal = filter_var($isActiveParam, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($boolVal !== null) {
                $query->where('is_active', $boolVal);
            }
        }

        $products = $query->get();
        $hppMap = $this->hppCalculator->calculateForCollection($products);

        foreach ($products as $product) {
            $product->setAttribute('hpp_metrics', $hppMap[$product->id] ?? null);
        }

        return $this->ok(
            ProductResource::collection($products)->resolve($request),
            'Daftar produk berhasil dimuat.',
        );
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $data = $request->validated();

        $categoryExists = Category::forRestaurant($restaurant)
            ->whereKey($data['category_id'])
            ->exists();

        if (! $categoryExists) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori tidak valid untuk restoran Anda.',
            ]);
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

        return $this->created(
            new ProductResource($this->hydrateWithHpp($product)),
            'Produk berhasil ditambahkan.',
        );
    }

    public function show(Request $request, Product $product): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($product, $restaurant);

        return $this->ok(
            new ProductResource($this->hydrateWithHpp($product)),
            'Detail produk berhasil dimuat.',
        );
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($product, $restaurant);

        $data = $request->validated();

        $categoryExists = Category::forRestaurant($restaurant)
            ->whereKey($data['category_id'])
            ->exists();

        if (! $categoryExists) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori tidak valid untuk restoran Anda.',
            ]);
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

        return $this->ok(
            new ProductResource($this->hydrateWithHpp($product->refresh())),
            'Produk berhasil diperbarui.',
        );
    }

    public function toggleActive(Request $request, Product $product): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($product, $restaurant);

        $product->update(['is_active' => ! $product->is_active]);
        $stateLabel = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return $this->ok(
            new ProductResource($this->hydrateWithHpp($product->refresh())),
            "Produk \"{$product->name}\" berhasil {$stateLabel}.",
        );
    }

    public function updateRecipes(UpdateProductRecipesRequest $request, Product $product): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($product, $restaurant);

        $rawRows = $request->validated('recipes') ?? [];
        $merged = [];
        foreach ($rawRows as $row) {
            $ingId = (string) ($row['ingredient_id'] ?? '');
            $qty = (float) ($row['quantity'] ?? 0);
            if ($ingId === '' || $qty <= 0) {
                continue;
            }
            $merged[$ingId] = round(($merged[$ingId] ?? 0.0) + $qty, 3);
        }

        if ($merged !== []) {
            $validIds = Ingredient::forRestaurant($restaurant)
                ->whereIn('id', array_keys($merged))
                ->pluck('id')
                ->all();

            if (count($validIds) !== count($merged)) {
                throw ValidationException::withMessages([
                    'recipes' => 'Salah satu bahan baku tidak ditemukan pada restoran Anda.',
                ]);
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

        return $this->ok(
            new ProductResource($this->hydrateWithHpp($product->refresh())),
            "Komposisi resep \"{$product->name}\" berhasil diperbarui dan HPP telah dihitung ulang.",
        );
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($product, $restaurant);

        $product->delete();

        return $this->ok(null, 'Produk berhasil dihapus.');
    }

    private function hydrateWithHpp(Product $product): Product
    {
        $product->load(['category:id,name', 'recipes.ingredient']);
        $product->setAttribute('hpp_metrics', $this->hppCalculator->calculateProduct($product));

        return $product;
    }
}
