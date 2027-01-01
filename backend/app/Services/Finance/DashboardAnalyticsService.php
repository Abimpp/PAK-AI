<?php

namespace App\Services\Finance;

use App\Enums\CashTransactionStatus;
use App\Enums\SaleStatus;
use App\Models\AiRecommendation;
use App\Models\CashTransaction;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Services\Catalog\InventoryService;
use Carbon\CarbonInterface;

class DashboardAnalyticsService
{
    public function __construct(
        public CashflowService $cashflowService,
        public InventoryService $inventoryService,
    ) {}

    /**
     * @return array{
     *     period: array{start: string, end: string},
     *     kpis: array<string, mixed>,
     *     cash_summary: array<string, mixed>,
     *     cashflow_chart: array{labels: array<int, string>, cash_in: array<int, float>, cash_out: array<int, float>},
     *     ai_highlight: array{pending_count: int, max_slots: int, previews: array<int, array<string, mixed>>},
     *     menu_performance: array{best_sellers: array<int, array<string, mixed>>, worst_sellers: array<int, array<string, mixed>>},
     *     ingredient_alerts: array<string, mixed>,
     *     recent_sales: array<int, array<string, mixed>>
     * }
     */
    public function build(Restaurant $restaurant, CarbonInterface $start, CarbonInterface $end): array
    {
        $periodStart = $start->copy()->startOfDay();
        $periodEnd = $end->copy()->endOfDay();

        $daysSpan = max(1, $periodStart->diffInDays($periodEnd) + 1);
        $prevEnd = $periodStart->copy()->subSecond();
        $prevStart = $periodStart->copy()->subDays($daysSpan)->startOfDay();

        $paidSales = Sale::forRestaurant($restaurant)
            ->where('status', SaleStatus::Paid)
            ->whereBetween('transaction_date', [$periodStart, $periodEnd])
            ->with('details')
            ->get();

        $prevPaidSales = Sale::forRestaurant($restaurant)
            ->where('status', SaleStatus::Paid)
            ->whereBetween('transaction_date', [$prevStart, $prevEnd])
            ->get(['grand_total']);

        $totalSales = round((float) $paidSales->sum('grand_total'), 2);
        $prevTotalSales = round((float) $prevPaidSales->sum('grand_total'), 2);
        $totalTransactions = $paidSales->count();
        $averageOrderValue = $totalTransactions > 0 ? round($totalSales / $totalTransactions, 2) : 0.0;

        // Estimasi Laba Kotor Penjualan berbasis snapshot HPP (unit_cost) — terpisah dari fluktuasi belanja stok harian
        $totalCogs = 0.0;
        foreach ($paidSales as $sale) {
            foreach ($sale->details as $detail) {
                $totalCogs += (float) $detail->unit_cost * $detail->quantity;
            }
        }
        $estimatedGrossProfit = round($totalSales - $totalCogs, 2);
        $grossSalesMargin = $totalSales > 0 ? round($estimatedGrossProfit / $totalSales, 4) : 0.0;

        $cashTxs = CashTransaction::forRestaurant($restaurant)
            ->where('status', CashTransactionStatus::Posted)
            ->whereBetween('transaction_date', [$periodStart, $periodEnd])
            ->get();

        $prevCashTxs = CashTransaction::forRestaurant($restaurant)
            ->where('status', CashTransactionStatus::Posted)
            ->whereBetween('transaction_date', [$prevStart, $prevEnd])
            ->get();

        $cashSummary = CashflowService::summarize($cashTxs, (float) $restaurant->opening_cash_balance);
        $prevCashSummary = CashflowService::summarize($prevCashTxs, 0.0);

        $pendingPromos = AiRecommendation::forRestaurant($restaurant)
            ->pendingPromoQueue()
            ->latest('created_at')
            ->get();

        $maxSlots = (int) config('serbai.ai.max_pending_promo_recommendations', 5);

        $recentSales = Sale::forRestaurant($restaurant)
            ->withCount('details')
            ->latest('transaction_date')
            ->limit(5)
            ->get()
            ->map(fn (Sale $sale): array => [
                'id' => $sale->id,
                'invoice_number' => $sale->invoice_number,
                'transaction_date' => $sale->transaction_date->toIso8601String(),
                'items_count' => $sale->details_count,
                'grand_total' => (float) $sale->grand_total,
                'payment_method' => $sale->payment_method->value,
                'payment_provider' => $sale->payment_provider,
                'payment_status' => $sale->payment_status?->value,
                'status' => $sale->status->value,
            ])
            ->all();

        return [
            'period' => [
                'start' => $periodStart->toDateString(),
                'end' => $periodEnd->toDateString(),
            ],
            'kpis' => [
                'total_sales' => $totalSales,
                'sales_trend_ratio' => $this->trendRatio($totalSales, $prevTotalSales),
                'total_cash_out' => $cashSummary['total_out'],
                'cash_out_trend_ratio' => $this->trendRatio($cashSummary['total_out'], $prevCashSummary['total_out']),
                'estimated_gross_profit' => $estimatedGrossProfit,
                'gross_sales_margin' => $grossSalesMargin,
                'operating_cash_profit' => $cashSummary['operating_profit'],
                'net_cash_margin' => $cashSummary['net_cash_margin'],
                'ending_cash_balance' => $cashSummary['ending_balance'],
                'total_transactions' => $totalTransactions,
                'average_order_value' => $averageOrderValue,
            ],
            'cash_summary' => $cashSummary,
            'cashflow_chart' => $this->cashflowService->dailySeries($restaurant, 30, $periodEnd),
            'ai_highlight' => [
                'pending_count' => $pendingPromos->count(),
                'max_slots' => $maxSlots,
                'previews' => $pendingPromos->take(2)->map(fn (AiRecommendation $rec): array => [
                    'id' => $rec->id,
                    'title' => $rec->title,
                    'type' => $rec->type->value,
                    'explanation' => $rec->explanation,
                    'recommendation_data' => $rec->recommendation_data,
                ])->values()->all(),
            ],
            'menu_performance' => $this->menuPerformance($restaurant, $periodStart, $periodEnd),
            'ingredient_alerts' => $this->inventoryService->getAlerts($restaurant),
            'recent_sales' => $recentSales,
        ];
    }

    /**
     * @return array{best_sellers: array<int, array<string, mixed>>, worst_sellers: array<int, array<string, mixed>>}
     */
    public function menuPerformance(Restaurant $restaurant, CarbonInterface $start, CarbonInterface $end, int $limit = 5): array
    {
        $products = Product::forRestaurant($restaurant)
            ->where('is_active', true)
            ->get(['id', 'name', 'selling_price']);

        $salesByProduct = SaleDetail::query()
            ->selectRaw('sale_details.product_id, SUM(sale_details.quantity) as total_qty, SUM(sale_details.subtotal) as total_revenue')
            ->join('sales', 'sales.id', '=', 'sale_details.sale_id')
            ->where('sales.restaurant_id', $restaurant->id)
            ->where('sales.status', SaleStatus::Paid->value)
            ->whereBetween('sales.transaction_date', [$start, $end])
            ->groupBy('sale_details.product_id')
            ->get()
            ->keyBy('product_id');

        $rows = $products->map(function (Product $product) use ($salesByProduct): array {
            $stat = $salesByProduct->get($product->id);

            return [
                'product_id' => $product->id,
                'name' => $product->name,
                'selling_price' => (float) $product->selling_price,
                'quantity_sold' => (int) ($stat->total_qty ?? 0),
                'revenue' => round((float) ($stat->total_revenue ?? 0), 2),
            ];
        })->values()->all();

        $best = $rows;
        usort($best, fn (array $a, array $b): int => [$b['quantity_sold'], $b['revenue']] <=> [$a['quantity_sold'], $a['revenue']]);

        $worst = $rows;
        usort($worst, fn (array $a, array $b): int => [$a['quantity_sold'], $a['revenue']] <=> [$b['quantity_sold'], $b['revenue']]);

        return [
            'best_sellers' => array_slice($best, 0, $limit),
            'worst_sellers' => array_slice($worst, 0, $limit),
        ];
    }

    private function trendRatio(float $current, float $previous): ?float
    {
        if ($previous <= 0.0) {
            return null;
        }

        return round(($current - $previous) / $previous, 4);
    }
}
