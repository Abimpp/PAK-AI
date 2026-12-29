<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Http\Requests\PosCheckoutRequest;
use App\Http\Requests\SwitchSaleToCashRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Services\Payment\PaymentGatewayManager;
use App\Services\Pos\PosCheckoutService;
use App\Services\Pos\PosPaymentService;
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
        public PosPaymentService $posPayment,
        public PaymentGatewayManager $gatewayManager,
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
            'qrisConfig' => $this->gatewayManager->resolveSummaryForUi($restaurant),
            'invoicePreview' => 'INV-'.$nowWib->format('Ymd').'-BARU',
            'currentDateTime' => Format::dateShort($nowWib).' • '.$nowWib->format('H:i').' WIB',
        ]);
    }

    public function checkout(PosCheckoutRequest $request): JsonResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        $result = $this->posCheckout->checkout($restaurant, $request->user(), $request->validated());

        $sale = $result['sale'];
        $isPending = $sale->isPending();

        $message = $isPending
            ? 'Tagihan QRIS berhasil dibuat. Stok bahan dan Buku Arus Kas akan tercatat otomatis setelah pembayaran lunas.'
            : 'Transaksi berhasil disimpan dan tercatat otomatis di Buku Arus Kas.';

        return response()->json([
            'message' => $message,
            'sale' => $this->serializeSaleResponse($sale, $restaurant),
            'payment' => $this->posPayment->serializePaymentPayload($sale, $restaurant),
            'restaurant' => [
                'name' => $restaurant->name,
                'address' => $restaurant->address,
                'phone' => $restaurant->phone,
            ],
            'stock_warnings' => $this->formatStockWarnings($result['stock_warnings']),
        ], 201);
    }

    public function paymentStatus(Request $request, Sale $sale): JsonResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($sale->restaurant_id === $restaurant->id, 403);

        $result = $this->posPayment->syncGatewayStatus($sale);

        return response()->json([
            'sale' => $this->serializeSaleResponse($result['sale'], $restaurant),
            'payment' => $this->posPayment->serializePaymentPayload($result['sale'], $restaurant),
            'restaurant' => [
                'name' => $restaurant->name,
                'address' => $restaurant->address,
                'phone' => $restaurant->phone,
            ],
            'stock_warnings' => $this->formatStockWarnings($result['stock_warnings']),
        ]);
    }

    public function confirmPayment(Request $request, Sale $sale): JsonResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($sale->restaurant_id === $restaurant->id, 403);

        $result = $this->posPayment->confirmLocalQris($sale);

        return response()->json([
            'message' => $result['already_settled']
                ? 'Transaksi ini sudah lunas sebelumnya.'
                : 'Pembayaran QRIS dikonfirmasi lunas dan tercatat otomatis di Buku Arus Kas.',
            'sale' => $this->serializeSaleResponse($result['sale'], $restaurant),
            'payment' => $this->posPayment->serializePaymentPayload($result['sale'], $restaurant),
            'restaurant' => [
                'name' => $restaurant->name,
                'address' => $restaurant->address,
                'phone' => $restaurant->phone,
            ],
            'stock_warnings' => $this->formatStockWarnings($result['stock_warnings']),
        ]);
    }

    public function simulatePaid(Request $request, Sale $sale): JsonResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($sale->restaurant_id === $restaurant->id, 403);

        $result = $this->posPayment->simulateSandboxPayment($sale);

        return response()->json([
            'message' => 'Simulasi pembayaran Midtrans Sandbox berhasil. Transaksi telah ditandai lunas.',
            'sale' => $this->serializeSaleResponse($result['sale'], $restaurant),
            'payment' => $this->posPayment->serializePaymentPayload($result['sale'], $restaurant),
            'restaurant' => [
                'name' => $restaurant->name,
                'address' => $restaurant->address,
                'phone' => $restaurant->phone,
            ],
            'stock_warnings' => $this->formatStockWarnings($result['stock_warnings']),
        ]);
    }

    public function switchToCash(SwitchSaleToCashRequest $request, Sale $sale): JsonResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($sale->restaurant_id === $restaurant->id, 403);

        $result = $this->posPayment->switchPendingToCash($sale, (float) $request->validated('paid_amount'));

        return response()->json([
            'message' => $result['switched_to_cash']
                ? 'Pembayaran dialihkan ke Tunai dan transaksi berhasil disimpan ke Buku Arus Kas.'
                : 'QRIS ternyata sudah dibayar di Midtrans sehingga transaksi langsung ditandai lunas sebagai QRIS.',
            'sale' => $this->serializeSaleResponse($result['sale'], $restaurant),
            'payment' => $this->posPayment->serializePaymentPayload($result['sale'], $restaurant),
            'restaurant' => [
                'name' => $restaurant->name,
                'address' => $restaurant->address,
                'phone' => $restaurant->phone,
            ],
            'stock_warnings' => $this->formatStockWarnings($result['stock_warnings']),
        ]);
    }

    public function cancelPending(Request $request, Sale $sale): JsonResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($sale->restaurant_id === $restaurant->id, 403);

        $reason = trim((string) $request->input('reason', '')) ?: 'Dibatalkan oleh kasir sebelum dibayar';
        $cancelled = $this->posPayment->cancelPending($sale, $reason);

        return response()->json([
            'message' => "Tagihan {$cancelled->invoice_number} dibatalkan. Stok dan Buku Arus Kas tidak berubah.",
            'sale' => $this->serializeSaleResponse($cancelled, $restaurant),
            'payment' => $this->posPayment->serializePaymentPayload($cancelled, $restaurant),
        ]);
    }

    public function regenerateQris(Request $request, Sale $sale): JsonResponse
    {
        $restaurant = $this->restaurantContext->resolveOrFail($request->user());
        abort_unless($sale->restaurant_id === $restaurant->id, 403);

        $updated = $this->posPayment->regenerateQris($sale);

        return response()->json([
            'message' => 'Kode QRIS baru berhasil dibuat.',
            'sale' => $this->serializeSaleResponse($updated, $restaurant),
            'payment' => $this->posPayment->serializePaymentPayload($updated, $restaurant),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSaleResponse(Sale $sale, Restaurant $restaurant): array
    {
        $sale->loadMissing(['details.product', 'details.promotion']);

        $items = $sale->details->map(fn ($detail): array => [
            'name' => $detail->product?->name ?? 'Menu',
            'quantity' => $detail->quantity,
            'unit_price' => (float) $detail->unit_price,
            'subtotal' => (float) $detail->subtotal,
            'promotion_name' => $detail->promotion?->name,
        ])->values()->all();

        return [
            'id' => $sale->id,
            'invoice_number' => $sale->invoice_number,
            'status' => $sale->status->value,
            'status_label' => $sale->status->label(),
            'transaction_date' => Format::dateTimeShort($sale->transaction_date).' WIB',
            'payment_method' => $sale->payment_method->value,
            'payment_method_label' => $sale->payment_method->label(),
            'payment_provider' => $sale->payment_provider,
            'payment_provider_label' => $sale->paymentProviderLabel(),
            'total' => (float) $sale->total,
            'discount' => (float) $sale->discount,
            'grand_total' => (float) $sale->grand_total,
            'paid_amount' => (float) $sale->paid_amount,
            'change_amount' => (float) $sale->change_amount,
            'estimated_mdr_fee' => (float) $sale->estimated_mdr_fee,
            'note' => $sale->note,
            'items' => $items,
            'is_pending' => $sale->status === SaleStatus::Pending,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $warnings
     * @return array<int, array{ingredient_id: mixed, name: mixed, stock_label: string, minimum_label: string}>
     */
    private function formatStockWarnings(array $warnings): array
    {
        return array_map(fn (array $item): array => [
            'ingredient_id' => $item['ingredient_id'],
            'name' => $item['name'],
            'stock_label' => Format::quantity((float) $item['stock'], (string) $item['unit']),
            'minimum_label' => Format::quantity((float) $item['minimum_stock'], (string) $item['unit']),
        ], $warnings);
    }
}
