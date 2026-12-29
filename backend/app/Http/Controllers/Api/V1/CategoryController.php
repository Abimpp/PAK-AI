<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\StoreCategoryRequest;
use App\Http\Requests\Api\V1\UpdateCategoryRequest;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CategoryController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);

        $categories = Category::forRestaurant($restaurant)
            ->withCount('products')
            ->orderBy('name')
            ->get();

        return $this->ok(
            CategoryResource::collection($categories)->resolve($request),
            'Daftar kategori berhasil dimuat.',
        );
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => trim($request->validated('name')),
        ]);

        return $this->created(
            new CategoryResource($category->loadCount('products')),
            'Kategori berhasil ditambahkan.',
        );
    }

    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($category, $restaurant);

        $category->update([
            'name' => trim($request->validated('name')),
        ]);

        return $this->ok(
            new CategoryResource($category->refresh()->loadCount('products')),
            'Kategori berhasil diperbarui.',
        );
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $this->ensureRestaurantOwns($category, $restaurant);

        if ($category->products()->exists()) {
            throw ValidationException::withMessages([
                'category' => "Kategori \"{$category->name}\" masih memiliki produk. Pindahkan atau hapus produknya terlebih dahulu.",
            ]);
        }

        $category->delete();

        return $this->ok(null, 'Kategori berhasil dihapus.');
    }
}
