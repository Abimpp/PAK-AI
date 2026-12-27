<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Requests\PosCheckoutRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use App\Services\Pos\PosCheckoutService;
use App\Support\ActiveRestaurantContext;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
        public PosCheckoutService $posCheckout,
    ) {}

    public function index(Request $request): View
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());

        $categories = Category::forRestaurant($restaurant)
            ->orderBy('name')
            ->get(['id', 'name']);

        $products = Product::forRestaurant($restaurant)
            ->where('is_active', true)
            ->with('category:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'category_id' => $product->category_id,
                'category_name' => $product->category?->name ?? 'Menu Utama',
                'image_url' => $product->image_url,
                'selling_price' => (float) $product->selling_price,
            ])
            ->values()
            ->all();

        $promotions = Promotion::forRestaurant($restaurant)
            ->activeNow()
            ->with('details.product:id,name,selling_price,is_active,image_url')
            ->latest('created_at')
            ->get()
            ->filter(function (Promotion $promo): bool {
                if ($promo->details->isEmpty()) {
                    return false;
                }

                return $promo->details->every(
                    fn ($detail): bool => $detail->product !== null && $detail->product->is_active
                );
            })
            ->map(function (Promotion $promo): array {
                $normalPrice = 0.0;
                $composition = [];
                $coverImage = null;

                foreach ($promo->details as $detail) {
                    $normalPrice += (float) $detail->product->selling_price * $detail->quantity;
                    $composition[] = $detail->quantity.'× '.$detail->product->name;
                    if ($coverImage === null && ! empty($detail->product->image_url)) {
                        $coverImage = $detail->product->image_url;
                    }
                }

                $promoPrice = (float) $promo->promo_price;

                return [
                    'id' => $promo->id,
                    'name' => $promo->name,
                    'description' => $promo->description,
                    'source' => $promo->source->value,
                    'source_label' => $promo->source->value === 'ai' ? 'Promo AI' : 'Promo',
                    'normal_price' => round($normalPrice, 2),
                    'promo_price' => $promoPrice,
                    'savings' => max(0.0, round($normalPrice - $promoPrice, 2)),
                    'composition' => implode(' + ', $composition),
                    'image_url' => $coverImage,
                ];
            })
            ->values()
            ->all();

        $nowWib = now('Asia/Jakarta');

        return view('pos.index', [
            'restaurant' => $restaurant,
            'categories' => $categories,
            'products' => $products,
            'promotions' => $promotions,
            'paymentMethods' => PaymentMethod::cases(),
            'invoicePreview' => 'INV-'.$nowWib->format('Ymd').'-BARU',
            'currentDateTime' => Format::dateShort($nowWib).' • '.$nowWib->format('H:i').' WIB',
        ]);
    }

    public function checkout(PosCheckoutRequest $request): JsonResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $result = $this->posCheckout->checkout($restaurant, $request->user(), $request->validated());

        $sale = $result['sale'];
        $warnings = array_map(fn (array $item): array => [
            'ingredient_id' => $item['ingredient_id'],
            'name' => $item['name'],
            'stock_label' => Format::quantity((float) $item['stock'], (string) $item['unit']),
            'minimum_label' => Format::quantity((float) $item['minimum_stock'], (string) $item['unit']),
        ], $result['stock_warnings']);

        $items = $sale->details->map(fn ($detail): array => [
            'name' => $detail->product?->name ?? 'Menu',
            'quantity' => $detail->quantity,
            'unit_price' => (float) $detail->unit_price,
            'subtotal' => (float) $detail->subtotal,
            'promotion_name' => $detail->promotion?->name,
        ])->values()->all();

        return response()->json([
            'message' => 'Transaksi berhasil disimpan dan tercatat otomatis di Buku Arus Kas.',
            'sale' => [
                'id' => $sale->id,
                'invoice_number' => $sale->invoice_number,
                'transaction_date' => Format::dateTimeShort($sale->transaction_date).' WIB',
                'payment_method' => $sale->payment_method->value,
                'payment_method_label' => $sale->payment_method->label(),
                'total' => (float) $sale->total,
                'discount' => (float) $sale->discount,
                'grand_total' => (float) $sale->grand_total,
                'paid_amount' => (float) $sale->paid_amount,
                'change_amount' => (float) $sale->change_amount,
                'note' => $sale->note,
                'items' => $items,
            ],
            'restaurant' => [
                'name' => $restaurant->name,
                'address' => $restaurant->address,
                'phone' => $restaurant->phone,
            ],
            'stock_warnings' => $warnings,
        ], 201);
    }
}
