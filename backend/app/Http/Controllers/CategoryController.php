<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\ActiveRestaurantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
        ]);

        Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => trim($validated['name']),
        ]);

        return redirect()
            ->route('products.index')
            ->with('status', "Kategori \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($category->restaurant_id === $restaurant->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        $category->update(['name' => trim($validated['name'])]);

        return redirect()
            ->route('products.index')
            ->with('status', "Kategori berhasil diperbarui menjadi \"{$category->name}\".");
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($category->restaurant_id === $restaurant->id, 403);

        if ($category->products()->exists()) {
            return redirect()
                ->route('products.index')
                ->withErrors(['category' => "Kategori \"{$category->name}\" masih memiliki produk. Pindahkan atau hapus produknya terlebih dahulu."]);
        }

        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('products.index')
            ->with('status', "Kategori \"{$name}\" berhasil dihapus.");
    }
}
