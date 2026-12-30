<?php

namespace App\Services\Pos;

use App\Enums\CashCategory;
use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SaleStatus;
use App\Models\CashTransaction;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use App\Services\Catalog\HppCalculatorService;
use App\Services\Catalog\InventoryService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class PosCheckoutService
{
    public function __construct(
        public HppCalculatorService $hppCalculator,
        public InventoryService $inventoryService,
        public PosPaymentService $posPayment,
    ) {}

    /**
     * @param  array{
     *     items?: array<int, array{product_id: string, quantity: int}>,
     *     promotions?: array<int, array{promotion_id: string, quantity: int}>,
     *     payment_method?: PaymentMethod|string,
     *     discount?: float|int,
     *     paid_amount?: float|int|null,
     *     note?: string|null,
     *     transaction_date?: CarbonInterface|string|null
     * }  $payload
     * @return array{sale: Sale, stock_warnings: array<int, array<string, mixed>>}
     */
    public function checkout(Restaurant $restaurant, User $cashier, array $payload): array
    {
        $rawItems = $payload['items'] ?? [];
        $rawPromos = $payload['promotions'] ?? [];

        if ($rawItems === [] && $rawPromos === []) {
            throw ValidationException::withMessages([
                'items' => 'Keranjang pesanan tidak boleh kosong.',
            ]);
        }

        $paymentMethod = $payload['payment_method'] instanceof PaymentMethod
            ? $payload['payment_method']
            : PaymentMethod::from((string) ($payload['payment_method'] ?? PaymentMethod::Cash->value));

        $rawDate = $payload['transaction_date'] ?? null;
        $txDate = $rawDate instanceof CarbonInterface
            ? $rawDate
            : (! empty($rawDate) ? now()->parse($rawDate) : now());

        $detailRows = [];
        $gatewayItems = [];
        $totalNormal = 0.0;
        $promoDiscountTotal = 0.0;

        // 1. Produk reguler (multi-item)
        if ($rawItems !== []) {
            $mergedItems = [];
            foreach ($rawItems as $row) {
                $qty = (int) ($row['quantity'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                $pid = (string) $row['product_id'];
                $mergedItems[$pid] = ($mergedItems[$pid] ?? 0) + $qty;
            }

            $products = Product::forRestaurant($restaurant)
                ->where('is_active', true)
                ->whereIn('id', array_keys($mergedItems))
                ->with('recipes.ingredient')
                ->get()
                ->keyBy('id');

            foreach ($mergedItems as $productId => $qty) {
                $product = $products->get($productId);
                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => 'Produk tidak ditemukan atau sedang nonaktif.',
                    ]);
                }

                $hppData = $this->hppCalculator->calculateProduct($product);
                $unitPrice = (float) $product->selling_price;
                $subtotal = round($unitPrice * $qty, 2);
                $totalNormal += $subtotal;

                $detailRows[] = [
                    'product_id' => $product->id,
                    'promotion_id' => null,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'unit_cost' => $hppData['hpp'],
                    'subtotal' => $subtotal,
                ];
                $gatewayItems[] = [
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                ];
            }
        }

        // 2. Paket Promo Bundling (dipecah ke sale_details agar stok & ranking Best Seller tetap akurat)
        if ($rawPromos !== []) {
            $promoIds = array_values(array_unique(array_column($rawPromos, 'promotion_id')));
            $promotions = Promotion::forRestaurant($restaurant)
                ->activeNow()
                ->whereIn('id', $promoIds)
                ->with('details.product.recipes.ingredient')
                ->get()
                ->keyBy('id');

            foreach ($rawPromos as $row) {
                $bundleQty = (int) ($row['quantity'] ?? 0);
                if ($bundleQty <= 0) {
                    continue;
                }

                $promo = $promotions->get((string) $row['promotion_id']);
                if (! $promo || $promo->details->isEmpty()) {
                    throw ValidationException::withMessages([
                        'promotions' => 'Promo bundling tidak tersedia atau sudah berakhir.',
                    ]);
                }

                $bundleNormalPerPack = 0.0;
                foreach ($promo->details as $pDetail) {
                    if (! $pDetail->product || ! $pDetail->product->is_active) {
                        throw ValidationException::withMessages([
                            'promotions' => 'Salah satu produk dalam paket promo sedang nonaktif.',
                        ]);
                    }
                    $bundleNormalPerPack += (float) $pDetail->product->selling_price * $pDetail->quantity;
                }

                $bundlePromoPrice = (float) $promo->promo_price;
                $bundleNormalTotal = round($bundleNormalPerPack * $bundleQty, 2);
                $bundlePromoTotal = round($bundlePromoPrice * $bundleQty, 2);
                $promoDiscountTotal += max(0.0, round($bundleNormalTotal - $bundlePromoTotal, 2));
                $totalNormal += $bundleNormalTotal;

                $allocated = 0.0;
                $detailCount = $promo->details->count();
                foreach ($promo->details->values() as $idx => $pDetail) {
                    $product = $pDetail->product;
                    $hppData = $this->hppCalculator->calculateProduct($product);
                    $itemQty = $pDetail->quantity * $bundleQty;
                    $itemNormal = (float) $product->selling_price * $itemQty;

                    if ($idx === $detailCount - 1) {
                        $itemAllocatedTotal = round($bundlePromoTotal - $allocated, 2);
                    } else {
                        $ratio = $bundleNormalTotal > 0 ? ($itemNormal / $bundleNormalTotal) : (1 / $detailCount);
                        $itemAllocatedTotal = round($bundlePromoTotal * $ratio, 2);
                        $allocated += $itemAllocatedTotal;
                    }

                    $detailRows[] = [
                        'product_id' => $product->id,
                        'promotion_id' => $promo->id,
                        'quantity' => $itemQty,
                        'unit_price' => $itemQty > 0 ? round($itemAllocatedTotal / $itemQty, 2) : 0.0,
                        'unit_cost' => $hppData['hpp'],
                        'subtotal' => $itemAllocatedTotal,
                    ];
                    $gatewayItems[] = [
                        'product_id' => $product->id,
                        'name' => $product->name,
                        'quantity' => $itemQty,
                        'subtotal' => $itemAllocatedTotal,
                    ];
                }
            }
        }

        if ($detailRows === []) {
            throw ValidationException::withMessages([
                'items' => 'Minimal 1 item pesanan dengan jumlah lebih dari 0 wajib dipilih.',
            ]);
        }

        $manualDiscount = max(0.0, (float) ($payload['discount'] ?? 0));
        $totalDiscount = min($totalNormal, round($promoDiscountTotal + $manualDiscount, 2));
        $grandTotal = round(max(0.0, $totalNormal - $totalDiscount), 2);
        $note = trim((string) ($payload['note'] ?? '')) ?: null;
        $invoiceNumber = $this->generateInvoiceNumber($txDate);

        if ($paymentMethod === PaymentMethod::Cash) {
            $paidAmount = isset($payload['paid_amount']) && $payload['paid_amount'] !== ''
                ? (float) $payload['paid_amount']
                : $grandTotal;

            if ($paidAmount < $grandTotal) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Jumlah bayar tunai kurang dari Grand Total.',
                ]);
            }

            $changeAmount = round(max(0.0, $paidAmount - $grandTotal), 2);

            return DB::transaction(function () use ($restaurant, $cashier, $invoiceNumber, $totalNormal, $totalDiscount, $grandTotal, $paidAmount, $changeAmount, $note, $txDate, $detailRows): array {
                $sale = Sale::create([
                    'restaurant_id' => $restaurant->id,
                    'cashier_id' => $cashier->id,
                    'invoice_number' => $invoiceNumber,
                    'total' => round($totalNormal, 2),
                    'discount' => $totalDiscount,
                    'grand_total' => $grandTotal,
                    'payment_method' => PaymentMethod::Cash,
                    'payment_provider' => 'cash',
                    'paid_amount' => round($paidAmount, 2),
                    'change_amount' => $changeAmount,
                    'status' => SaleStatus::Paid,
                    'payment_status' => PaymentStatus::Settled,
                    'paid_at' => $txDate,
                    'stock_deducted_at' => $txDate,
                    'estimated_mdr_fee' => 0,
                    'note' => $note,
                    'transaction_date' => $txDate,
                ]);

                foreach ($detailRows as $row) {
                    SaleDetail::create(array_merge($row, ['sale_id' => $sale->id]));
                }

                CashTransaction::create([
                    'restaurant_id' => $restaurant->id,
                    'user_id' => $cashier->id,
                    'sale_id' => $sale->id,
                    'type' => CashTransactionType::In,
                    'category' => CashCategory::Penjualan,
                    'description' => "Pembayaran Kasir — {$invoiceNumber} (Tunai)",
                    'amount' => $grandTotal,
                    'status' => CashTransactionStatus::Posted,
                    'transaction_date' => $txDate,
                ]);

                $stockWarnings = $this->inventoryService->deductForSale($sale);

                return [
                    'sale' => $sale->load(['details.product', 'details.promotion', 'cashTransaction']),
                    'stock_warnings' => $stockWarnings,
                ];
            });
        }

        // QRIS: panggil prepareQrisCharge (termasuk charge HTTP Midtrans) SEBELUM insert DB
        // agar tidak meninggalkan orphan Void invoice dan tidak menahan DB lock saat HTTP call.
        $prepared = $this->posPayment->prepareQrisCharge(
            $restaurant,
            $invoiceNumber,
            (int) round($grandTotal),
            $gatewayItems,
        );

        try {
            $sale = DB::transaction(function () use ($restaurant, $cashier, $invoiceNumber, $totalNormal, $totalDiscount, $grandTotal, $note, $txDate, $detailRows, $prepared): Sale {
                $created = Sale::create([
                    'restaurant_id' => $restaurant->id,
                    'cashier_id' => $cashier->id,
                    'invoice_number' => $invoiceNumber,
                    'total' => round($totalNormal, 2),
                    'discount' => $totalDiscount,
                    'grand_total' => $grandTotal,
                    'payment_method' => PaymentMethod::Qris,
                    'payment_provider' => $prepared['payment_provider'],
                    'payment_reference' => $prepared['payment_reference'],
                    'gateway_transaction_id' => $prepared['gateway_transaction_id'],
                    'paid_amount' => 0,
                    'change_amount' => 0,
                    'status' => SaleStatus::Pending,
                    'payment_status' => PaymentStatus::Pending,
                    'payment_expires_at' => $prepared['payment_expires_at'],
                    'paid_at' => null,
                    'stock_deducted_at' => null,
                    'estimated_mdr_fee' => $prepared['estimated_mdr_fee'],
                    'payment_metadata' => $prepared['payment_metadata'],
                    'note' => $note,
                    'transaction_date' => $txDate,
                ]);

                foreach ($detailRows as $row) {
                    SaleDetail::create(array_merge($row, ['sale_id' => $created->id]));
                }

                return $created;
            });
        } catch (Throwable $e) {
            if ($prepared['payment_provider'] === 'midtrans') {
                $this->posPayment->cancelGatewayChargeBestEffort(
                    $restaurant,
                    $prepared['payment_reference'],
                    $prepared['payment_metadata'],
                );
            }

            throw $e;
        }

        return [
            'sale' => $sale->load(['details.product', 'details.promotion', 'cashTransaction']),
            'stock_warnings' => [],
        ];
    }

    public function voidSale(Sale $sale, ?string $reason = null): Sale
    {
        return DB::transaction(function () use ($sale, $reason): Sale {
            $locked = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === SaleStatus::Void) {
                throw ValidationException::withMessages([
                    'sale' => 'Transaksi ini sudah dibatalkan (void) sebelumnya.',
                ]);
            }

            if ($locked->status === SaleStatus::Pending) {
                return $this->posPayment->cancelPendingLocked($locked, $reason);
            }

            $locked->status = SaleStatus::Void;
            if ($reason !== null && trim($reason) !== '') {
                $locked->note = trim(($locked->note ? $locked->note.' | ' : '').'Void: '.trim($reason));
            }

            if ($locked->payment_method === PaymentMethod::Qris) {
                $meta = is_array($locked->payment_metadata) ? $locked->payment_metadata : [];
                $meta['internal_void_refund_note'] = 'Void pembukuan internal: stok dan buku kas telah dipulihkan. Pengembalian dana QRIS ke pembeli dilakukan manual/tunai.';
                $meta['voided_at'] = now('Asia/Jakarta')->toIso8601String();
                $locked->payment_metadata = $meta;
            }

            $locked->save();

            CashTransaction::where('sale_id', $locked->id)->update([
                'status' => CashTransactionStatus::Void,
            ]);

            if ($locked->stock_deducted_at !== null) {
                $this->inventoryService->restoreForVoidSale($locked);
            }

            return $locked->refresh()->load(['details.product', 'cashTransaction']);
        });
    }

    private function generateInvoiceNumber(CarbonInterface $date): string
    {
        $prefix = 'INV-'.$date->copy()->timezone('Asia/Jakarta')->format('Ymd').'-';

        do {
            $suffix = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $candidate = $prefix.$suffix;
        } while (Sale::where('invoice_number', $candidate)->exists());

        return $candidate;
    }
}
