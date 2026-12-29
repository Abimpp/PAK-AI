<?php

namespace App\Http\Controllers;

use App\Services\Finance\DashboardAnalyticsService;
use App\Support\ActiveRestaurantContext;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        public ActiveRestaurantContext $restaurantContext,
        public DashboardAnalyticsService $dashboardAnalytics,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $restaurant = $this->restaurantContext->resolveOrFail($user);

        [$periodKey, $start, $end, $periodLabel, $shortPeriodTitle] = $this->resolvePeriod($request);

        $analytics = $this->dashboardAnalytics->build($restaurant, $start, $end);
        $kpis = $analytics['kpis'];
        $chart = $analytics['cashflow_chart'];

        $totalIn30d = array_sum($chart['cash_in']);
        $totalOut30d = array_sum($chart['cash_out']);
        $peakValue = $chart['cash_in'] !== [] ? max($chart['cash_in']) : 0.0;
        $peakIdx = $peakValue > 0 ? array_search($peakValue, $chart['cash_in'], true) : false;
        $peakDate = $peakIdx !== false ? ($chart['full_dates'][$peakIdx] ?? '') : '';

        return view('dashboard.index', [
            'user' => $user,
            'restaurant' => $restaurant,
            'periodKey' => $periodKey,
            'periodLabel' => $periodLabel,
            'shortPeriodTitle' => $shortPeriodTitle,
            'startDate' => $start->toDateString(),
            'endDate' => $end->toDateString(),
            'kpis' => $kpis,
            'salesTrend' => $this->formatTrend($kpis['sales_trend_ratio'], positiveIsGood: true),
            'cashOutTrend' => $this->formatTrend($kpis['cash_out_trend_ratio'], positiveIsGood: false),
            'chart' => $chart,
            'chartSummary' => [
                'total_in' => $totalIn30d,
                'total_out' => $totalOut30d,
                'peak_value' => $peakValue,
                'peak_date' => $peakDate,
            ],
            'aiHighlight' => [
                'pending_count' => $analytics['ai_highlight']['pending_count'],
                'max_slots' => $analytics['ai_highlight']['max_slots'],
                'previews' => $this->formatAiPreviews($analytics['ai_highlight']['previews']),
            ],
            'bestSellers' => array_slice($analytics['menu_performance']['best_sellers'], 0, 4),
            'worstSellers' => array_slice($analytics['menu_performance']['worst_sellers'], 0, 4),
            'ingredientAlerts' => $this->formatIngredientAlerts($analytics['ingredient_alerts']),
            'recentSales' => $this->formatRecentSales($analytics['recent_sales']),
        ]);
    }

    /**
     * @return array{0: string, 1: Carbon, 2: Carbon, 3: string, 4: string}
     */
    private function resolvePeriod(Request $request): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $period = (string) $request->query('period', 'month');

        if ($period === 'today') {
            $start = $now->copy()->startOfDay();
            $end = $now->copy()->endOfDay();

            return ['today', $start, $end, Format::dateShort($start), 'Hari Ini'];
        }

        if ($period === '7d') {
            $start = $now->copy()->subDays(6)->startOfDay();
            $end = $now->copy()->endOfDay();

            return ['7d', $start, $end, Format::dateShort($start).' – '.Format::dateShort($end), '7 Hari Terakhir'];
        }

        if ($period === 'custom') {
            $rawStart = (string) $request->query('start_date', '');
            $rawEnd = (string) $request->query('end_date', '');

            try {
                if ($rawStart !== '' && $rawEnd !== '') {
                    $start = Carbon::parse($rawStart, 'Asia/Jakarta')->startOfDay();
                    $end = Carbon::parse($rawEnd, 'Asia/Jakarta')->endOfDay();

                    if ($start->gt($end)) {
                        [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
                    }

                    return ['custom', $start, $end, Format::dateShort($start).' – '.Format::dateShort($end), 'Periode Pilihan'];
                }
            } catch (\Throwable) {
                // Fallback ke bulan ini bila format tanggal tidak valid
            }
        }

        $start = $now->copy()->startOfMonth();
        $end = $now->copy()->endOfMonth();

        return ['month', $start, $end, Format::monthYear($now), 'Bulan Ini'];
    }

    /**
     * @return array{text: string, variant: string, icon: ?string}
     */
    private function formatTrend(?float $ratio, bool $positiveIsGood): array
    {
        if ($ratio === null) {
            return [
                'text' => 'Periode awal tercatat',
                'variant' => 'neutral',
                'icon' => null,
            ];
        }

        if (abs($ratio) < 0.0005) {
            return [
                'text' => 'Stabil vs periode lalu',
                'variant' => 'neutral',
                'icon' => null,
            ];
        }

        $isUp = $ratio > 0;
        $isGood = $positiveIsGood ? $isUp : ! $isUp;

        return [
            'text' => Format::percent(abs($ratio), 1).' vs periode lalu',
            'variant' => $isGood ? 'success' : 'danger',
            'icon' => $isUp ? 'arrow-up' : 'arrow-down',
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $previews
     * @return array<int, array{id: string, title: string, highlight: string}>
     */
    private function formatAiPreviews(array $previews): array
    {
        return array_map(function (array $rec): array {
            $data = is_array($rec['recommendation_data'] ?? null) ? $rec['recommendation_data'] : [];
            $highlight = 'Siap ditinjau & disetujui';

            if (isset($data['normal_price'], $data['promo_price']) && (float) $data['normal_price'] > (float) $data['promo_price']) {
                $savings = (float) $data['normal_price'] - (float) $data['promo_price'];
                $marginText = isset($data['estimated_margin'])
                    ? ' • Margin est. '.Format::percent((float) $data['estimated_margin'], 0)
                    : '';
                $highlight = 'Hemat '.Format::rupiah($savings).'/paket'.$marginText;
            } elseif (isset($data['estimated_savings_per_portion'])) {
                $highlight = 'Hemat '.Format::rupiah((float) $data['estimated_savings_per_portion']).'/porsi';
            } elseif (isset($data['estimated_margin'])) {
                $highlight = 'Margin est. '.Format::percent((float) $data['estimated_margin'], 0);
            } elseif (! empty($data['strategy_tag'])) {
                $highlight = (string) $data['strategy_tag'];
            }

            return [
                'id' => (string) $rec['id'],
                'title' => (string) $rec['title'],
                'highlight' => $highlight,
            ];
        }, $previews);
    }

    /**
     * @param  array{low_stock: array<int, array<string, mixed>>, price_spikes: array<int, array<string, mixed>>}  $alerts
     * @return array<int, array{name: string, badge: string, variant: string, icon: string}>
     */
    private function formatIngredientAlerts(array $alerts): array
    {
        $rows = [];
        $seen = [];

        foreach ($alerts['low_stock'] as $item) {
            if (! ($item['is_critical'] ?? false)) {
                continue;
            }
            $id = (string) $item['ingredient_id'];
            $seen[$id] = true;
            $rows[] = [
                'name' => (string) $item['name'],
                'badge' => 'Stok Kritis: '.Format::quantity((float) $item['stock'], (string) $item['unit']).' / Min '.Format::quantity((float) $item['minimum_stock'], (string) $item['unit']),
                'variant' => 'danger',
                'icon' => 'alert-triangle',
            ];
        }

        foreach ($alerts['price_spikes'] as $spike) {
            $id = (string) $spike['ingredient_id'];
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $rows[] = [
                'name' => (string) $spike['name'],
                'badge' => 'Harga Naik +'.Format::percent((float) $spike['change_ratio'], 0),
                'variant' => 'danger',
                'icon' => 'trending-up',
            ];
        }

        foreach ($alerts['low_stock'] as $item) {
            $id = (string) $item['ingredient_id'];
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $rows[] = [
                'name' => (string) $item['name'],
                'badge' => 'Stok Menipis: '.Format::quantity((float) $item['stock'], (string) $item['unit']),
                'variant' => 'warning',
                'icon' => 'alert-triangle',
            ];
        }

        return array_slice($rows, 0, 4);
    }

    /**
     * @param  array<int, array<string, mixed>>  $sales
     * @return array<int, array{id: string, invoice_number: string, time: string, items_count: int, grand_total: float, payment_method: string, payment_provider: ?string, payment_status: ?string, status: string}>
     */
    private function formatRecentSales(array $sales): array
    {
        return array_map(function (array $sale): array {
            $time = Carbon::parse($sale['transaction_date'])->timezone('Asia/Jakarta')->format('H:i');

            return [
                'id' => (string) $sale['id'],
                'invoice_number' => (string) $sale['invoice_number'],
                'time' => $time,
                'items_count' => (int) $sale['items_count'],
                'grand_total' => (float) $sale['grand_total'],
                'payment_method' => (string) ($sale['payment_method'] ?? 'cash'),
                'payment_provider' => isset($sale['payment_provider']) ? (string) $sale['payment_provider'] : null,
                'payment_status' => isset($sale['payment_status']) ? (string) $sale['payment_status'] : null,
                'status' => (string) $sale['status'],
            ];
        }, array_slice($sales, 0, 4));
    }
}
