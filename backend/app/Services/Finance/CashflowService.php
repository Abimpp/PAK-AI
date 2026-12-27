<?php

namespace App\Services\Finance;

use App\Enums\CashCategory;
use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Models\CashTransaction;
use App\Models\Ingredient;
use App\Models\PurchaseDetail;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Catalog\InventoryService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashflowService
{
    public function __construct(
        public InventoryService $inventoryService,
    ) {}

    /**
     * Rumus resmi Arus Kas & Margin Kas (mengabaikan transaksi berstatus void).
     *
     * @param  iterable<int, CashTransaction|array<string, mixed>>  $transactions
     * @return array{
     *     opening_balance: float,
     *     total_in: float,
     *     total_out: float,
     *     net_cash_flow: float,
     *     ending_balance: float,
     *     sales: float,
     *     raw_materials: float,
     *     gross_cash_profit: float,
     *     gross_cash_margin: float,
     *     operating_expenses: float,
     *     operating_profit: float,
     *     net_cash_margin: float
     * }
     */
    public static function summarize(iterable $transactions, float $openingBalance = 0.0): array
    {
        $totalIn = 0.0;
        $totalOut = 0.0;
        $sales = 0.0;
        $rawMaterials = 0.0;
        $nonOperatingOut = 0.0;

        foreach ($transactions as $tx) {
            $status = $tx instanceof CashTransaction
                ? $tx->status->value
                : (string) ($tx['status'] ?? CashTransactionStatus::Posted->value);

            if ($status === CashTransactionStatus::Void->value) {
                continue;
            }

            $type = $tx instanceof CashTransaction
                ? $tx->type->value
                : (string) ($tx['type'] ?? '');

            $categoryValue = $tx instanceof CashTransaction
                ? $tx->category->value
                : (string) ($tx['category'] ?? '');

            $category = CashCategory::tryFrom($categoryValue);
            $amount = (float) ($tx instanceof CashTransaction ? $tx->amount : ($tx['amount'] ?? 0));

            if ($type === CashTransactionType::In->value) {
                $totalIn += $amount;
                if ($category?->isRevenue()) {
                    $sales += $amount;
                }
            } elseif ($type === CashTransactionType::Out->value) {
                $totalOut += $amount;
                if ($category === CashCategory::BelanjaBahan) {
                    $rawMaterials += $amount;
                }
                if ($category !== null && ! $category->isOperatingExpense()) {
                    $nonOperatingOut += $amount;
                }
            }
        }

        $netCashFlow = $totalIn - $totalOut;
        $endingBalance = $openingBalance + $netCashFlow;
        $grossProfit = $sales - $rawMaterials;
        $operatingExpenses = $totalOut - $nonOperatingOut;
        $operatingProfit = $sales - $operatingExpenses;

        return [
            'opening_balance' => round($openingBalance, 2),
            'total_in' => round($totalIn, 2),
            'total_out' => round($totalOut, 2),
            'net_cash_flow' => round($netCashFlow, 2),
            'ending_balance' => round($endingBalance, 2),
            'sales' => round($sales, 2),
            'raw_materials' => round($rawMaterials, 2),
            'gross_cash_profit' => round($grossProfit, 2),
            'gross_cash_margin' => $sales > 0 ? round($grossProfit / $sales, 4) : 0.0,
            'operating_expenses' => round($operatingExpenses, 2),
            'operating_profit' => round($operatingProfit, 2),
            'net_cash_margin' => $sales > 0 ? round($operatingProfit / $sales, 4) : 0.0,
        ];
    }

    /**
     * @param  array{
     *     type: CashTransactionType|string,
     *     category: CashCategory|string,
     *     amount: float|int,
     *     description?: string|null,
     *     transaction_date?: CarbonInterface|string|null,
     *     purchase_items?: array<int, array{ingredient_id: string, quantity: float|int, unit_price: float|int, input_unit?: string|null}>
     * }  $payload
     */
    public function recordManual(Restaurant $restaurant, User $user, array $payload): CashTransaction
    {
        $type = $payload['type'] instanceof CashTransactionType
            ? $payload['type']
            : CashTransactionType::from((string) $payload['type']);

        $category = $payload['category'] instanceof CashCategory
            ? $payload['category']
            : CashCategory::from((string) $payload['category']);

        $rawDate = $payload['transaction_date'] ?? null;
        $txDate = $rawDate instanceof CarbonInterface
            ? $rawDate
            : (! empty($rawDate) ? Carbon::parse($rawDate) : now());

        $purchaseItems = $payload['purchase_items'] ?? [];

        return DB::transaction(function () use ($restaurant, $user, $type, $category, $payload, $txDate, $purchaseItems): CashTransaction {
            $tx = CashTransaction::create([
                'restaurant_id' => $restaurant->id,
                'user_id' => $user->id,
                'sale_id' => null,
                'type' => $type,
                'category' => $category,
                'description' => trim((string) ($payload['description'] ?? '')) ?: null,
                'amount' => round((float) $payload['amount'], 2),
                'status' => CashTransactionStatus::Posted,
                'transaction_date' => $txDate,
            ]);

            if ($type === CashTransactionType::Out && $category === CashCategory::BelanjaBahan && $purchaseItems !== []) {
                $ingredientIds = array_values(array_unique(array_column($purchaseItems, 'ingredient_id')));
                $ingredients = Ingredient::forRestaurant($restaurant)
                    ->whereIn('id', $ingredientIds)
                    ->get()
                    ->keyBy('id');

                foreach ($purchaseItems as $row) {
                    $qty = (float) ($row['quantity'] ?? 0);
                    $unitPrice = (float) ($row['unit_price'] ?? 0);
                    if ($qty <= 0 || $unitPrice <= 0) {
                        continue;
                    }

                    $ingredient = $ingredients->get((string) $row['ingredient_id']);
                    if (! $ingredient) {
                        throw ValidationException::withMessages([
                            'purchase_items' => 'Bahan baku dalam rincian belanja tidak ditemukan untuk restoran ini.',
                        ]);
                    }

                    $inputUnit = ! empty($row['input_unit']) ? (string) $row['input_unit'] : $ingredient->unit;
                    $converted = InventoryService::convertToBaseUnit($qty, $inputUnit, $ingredient->unit);
                    $basePrice = InventoryService::convertUnitPriceToBase($unitPrice, $inputUnit, $ingredient->unit);

                    PurchaseDetail::create([
                        'cash_transaction_id' => $tx->id,
                        'ingredient_id' => $ingredient->id,
                        'quantity' => $converted['quantity'],
                        'unit_price' => $basePrice,
                    ]);

                    $this->inventoryService->updateStockAndPrice(
                        $ingredient,
                        stockDelta: $qty,
                        newBaseUnitPrice: $unitPrice,
                        inputUnit: $inputUnit,
                        recordedAt: $txDate,
                    );
                }
            }

            return $tx->load('purchaseDetails.ingredient');
        });
    }

    public function voidManual(CashTransaction $transaction): CashTransaction
    {
        if ($transaction->isFromPos()) {
            throw ValidationException::withMessages([
                'cash_transaction' => 'Kas dari penjualan POS hanya dapat dibatalkan melalui Void di Riwayat Transaksi.',
            ]);
        }

        if ($transaction->status === CashTransactionStatus::Void) {
            throw ValidationException::withMessages([
                'cash_transaction' => 'Transaksi kas ini sudah dibatalkan (void) sebelumnya.',
            ]);
        }

        $transaction->update(['status' => CashTransactionStatus::Void]);

        return $transaction->refresh();
    }

    /**
     * Deret waktu harian (Kas Masuk vs Kas Keluar) untuk grafik 30 hari Dashboard.
     *
     * @return array{labels: array<int, string>, full_dates: array<int, string>, cash_in: array<int, float>, cash_out: array<int, float>}
     */
    public function dailySeries(Restaurant $restaurant, int $days = 30, ?CarbonInterface $endDate = null): array
    {
        $end = ($endDate ? $endDate->copy() : now('Asia/Jakarta'))->endOfDay();
        $start = $end->copy()->subDays(max(1, $days - 1))->startOfDay();

        $rows = CashTransaction::forRestaurant($restaurant)
            ->where('status', CashTransactionStatus::Posted)
            ->whereBetween('transaction_date', [$start, $end])
            ->get(['type', 'amount', 'transaction_date']);

        $inMap = [];
        $outMap = [];

        foreach ($rows as $row) {
            $dayKey = $row->transaction_date->copy()->timezone('Asia/Jakarta')->toDateString();
            if ($row->type === CashTransactionType::In) {
                $inMap[$dayKey] = round(($inMap[$dayKey] ?? 0.0) + (float) $row->amount, 2);
            } else {
                $outMap[$dayKey] = round(($outMap[$dayKey] ?? 0.0) + (float) $row->amount, 2);
            }
        }

        $monthsShort = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $labels = [];
        $fullDates = [];
        $cashIn = [];
        $cashOut = [];

        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $dayMonth = $cursor->day.' '.$monthsShort[$cursor->month];
            $labels[] = $dayMonth;
            $fullDates[] = $dayMonth.' '.$cursor->year;
            $cashIn[] = $inMap[$key] ?? 0.0;
            $cashOut[] = $outMap[$key] ?? 0.0;
            $cursor->addDay();
        }

        return [
            'labels' => $labels,
            'full_dates' => $fullDates,
            'cash_in' => $cashIn,
            'cash_out' => $cashOut,
        ];
    }
}
