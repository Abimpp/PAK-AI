<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentMethod;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use App\Services\Payment\PaymentGatewayManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PosCatalogController extends ApiController
{
    public function __construct(
        public PaymentGatewayManager $gatewayManager,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);

        $categories = Category::forRestaurant($restaurant)
            ->orderBy('name')
            ->get(['id', 'name', 'created_at', 'updated_at']);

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
                'image_url' => self::absoluteUrl($product->image_url),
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
                    fn ($detail): bool => $detail->product !== null && $detail->product->is_active,
                );
            })
            ->map(function (Promotion $promo): array {
                $normalPrice = 0.0;
                $coverImage = null;
                $items = [];

                foreach ($promo->details as $detail) {
                    $normalPrice += (float) $detail->product->selling_price * $detail->quantity;
                    if ($coverImage === null && ! empty($detail->product->image_url)) {
                        $coverImage = self::absoluteUrl($detail->product->image_url);
                    }
                    $items[] = [
                        'product_id' => $detail->product_id,
                        'product_name' => $detail->product->name,
                        'quantity' => (int) $detail->quantity,
                        'item_role' => $detail->item_role->value,
                    ];
                }

                $promoPrice = (float) $promo->promo_price;

                return [
                    'id' => $promo->id,
                    'name' => $promo->name,
                    'description' => $promo->description,
                    'type' => $promo->type->value,
                    'source' => $promo->source->value,
                    'normal_price' => round($normalPrice, 2),
                    'promo_price' => $promoPrice,
                    'savings' => max(0.0, round($normalPrice - $promoPrice, 2)),
                    'image_url' => $coverImage,
                    'items' => $items,
                ];
            })
            ->values()
            ->all();

        $paymentMethods = array_map(
            fn (PaymentMethod $method): array => [
                'value' => $method->value,
                'label' => $method->label(),
            ],
            PaymentMethod::cases(),
        );

        $qrisConfig = $this->gatewayManager->resolveSummaryForUi($restaurant);
        $qrisConfig['qris_image_url'] = self::absoluteUrl($qrisConfig['qris_image_url'] ?? null);

        return $this->ok([
            'categories' => CategoryResource::collection($categories)->resolve($request),
            'products' => $products,
            'promotions' => $promotions,
            'payment_methods' => $paymentMethods,
            'qris_config' => $qrisConfig,
        ], 'Katalog POS berhasil dimuat.');
    }
}
