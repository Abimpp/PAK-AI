<?php

namespace App\Services\Ai;

use App\Enums\AiRecommendationType;
use App\Enums\RecommendationStatus;
use App\Enums\SaleStatus;
use App\Models\AiRecommendation;
use App\Models\Product;
use App\Models\ProfitTarget;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Services\Catalog\HppCalculatorService;
use App\Services\Finance\DashboardAnalyticsService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SalesStrategyService
{
    public function __construct(
        public DashboardAnalyticsService $dashboardAnalytics,
        public HppCalculatorService $hppCalculator,
    ) {}

    /**
     * Membangun data lengkap Screen 5C: Target Profit, 3-Tier Decoy Product, Happy Hour Jam Sepi, & Evaluasi Harga Saran.
     *
     * @return array<string, mixed>
     */
    public function build(Restaurant $restaurant): array
    {
        $now = Carbon::now('Asia/Jakarta');

        // 1. Target Profit Bulanan
        $target = ProfitTarget::forRestaurant($restaurant)->latest('end_date')->first();
        $targetStart = $target?->start_date ? $target->start_date->copy()->timezone('Asia/Jakarta') : $now->copy()->startOfMonth();
        $targetEnd = $target?->end_date ? $target->end_date->copy()->timezone('Asia/Jakarta') : $now->copy()->endOfMonth();
        $targetAmount = $target ? (float) $target->target_amount : 15000000.0;

        $dash = $this->dashboardAnalytics->build($restaurant, $targetStart, $targetEnd);
        $achieved = max(0.0, (float) $dash['kpis']['estimated_gross_profit']);
        $remaining = max(0.0, round($targetAmount - $achieved, 2));
        $progressPct = $targetAmount > 0 ? min(100, (int) round(($achieved / $targetAmount) * 100)) : 0;
        $daysLeft = max(1, (int) $now->copy()->startOfDay()->diffInDays($targetEnd->copy()->endOfDay(), false) + 1);
        $neededPerDay = round($remaining / $daysLeft, 0);

        $products = Product::forRestaurant($restaurant)
            ->where('is_active', true)
            ->with(['category:id,name', 'recipes.ingredient'])
            ->get();

        $hppMap = $this->hppCalculator->calculateForCollection($products);

        // Volume 30 hari per produk
        $sales30d = SaleDetail::query()
            ->selectRaw('sale_details.product_id, SUM(sale_details.quantity) as total_qty')
            ->join('sales', 'sales.id', '=', 'sale_details.sale_id')
            ->where('sales.restaurant_id', $restaurant->id)
            ->where('sales.status', SaleStatus::Paid->value)
            ->where('sales.transaction_date', '>=', $now->copy()->subDays(30)->startOfDay())
            ->groupBy('sale_details.product_id')
            ->pluck('total_qty', 'product_id');

        // 2. Strategi 3-Tier Decoy Product (dinamis dari katalog toko)
        $decoy = $this->buildDecoyTiers($products, $hppMap);

        // 3. Strategi Promo Jam Sepi (Happy Hour) dari timestamp aktual sales
        $happyHour = $this->buildHappyHourStrategy($restaurant, $products, $hppMap, $sales30d, $now);

        // 4. Evaluasi Harga Menu (Menu Engineering & Harga Saran + Stale Check)
        $priceEvaluations = $this->buildPriceEvaluations($restaurant, $products, $hppMap, $sales30d);

        return [
            'profit_target' => [
                'id' => $target?->id,
                'target_amount' => $targetAmount,
                'achieved' => $achieved,
                'remaining' => $remaining,
                'progress_percent' => $progressPct,
                'days_left' => $daysLeft,
                'needed_per_day' => $neededPerDay,
                'start_date' => $targetStart->toDateString(),
                'end_date' => $targetEnd->toDateString(),
            ],
            'decoy' => $decoy,
            'happy_hour' => $happyHour,
            'price_evaluations' => $priceEvaluations,
        ];
    }

    /**
     * Membangun strategi 3-tier decoy pricing untuk chatbot/agent berdasarkan nama menu opsional.
     *
     * @param  array<int, string>  $productNames
     * @return ?array<string, mixed>
     */
    public function buildDecoyForMenu(Restaurant $restaurant, array $productNames = []): ?array
    {
        $products = Product::forRestaurant($restaurant)
            ->where('is_active', true)
            ->with(['category:id,name', 'recipes.ingredient'])
            ->get();

        if ($products->count() < 2) {
            return null;
        }

        $hppMap = $this->hppCalculator->calculateForCollection($products);
        $preferred = collect();

        foreach ($productNames as $rawName) {
            $needle = mb_strtolower(trim((string) $rawName));
            if ($needle === '') {
                continue;
            }
            $match = $products->first(
                fn (Product $p): bool => str_contains(mb_strtolower($p->name), $needle) && ! $preferred->contains('id', $p->id)
            );
            if ($match) {
                $preferred->push($match);
            }
        }

        return $this->buildDecoyTiers($products, $hppMap, $preferred);
    }

    /**
     * @param  Collection<int, Product>  $products
     * @param  array<string, array<string, mixed>>  $hppMap
     * @param  ?Collection<int, Product>  $preferred
     * @return ?array<string, mixed>
     */
    private function buildDecoyTiers($products, array $hppMap, $preferred = null): ?array
    {
        if ($products->count() < 2) {
            return null;
        }

        $preferred = $preferred ?? collect();
        $isDrink = fn (Product $p): bool => str_contains(mb_strtolower($p->category?->name ?? ''), 'minum')
            || str_contains(mb_strtolower($p->name), 'es ')
            || str_contains(mb_strtolower($p->name), 'teh')
            || str_contains(mb_strtolower($p->name), 'kopi')
            || str_contains(mb_strtolower($p->name), 'jus');

        $mains = $products->filter(fn (Product $p): bool => ! $isDrink($p) && (float) $p->selling_price >= 14000)->sortBy('selling_price')->values();
        $drinks = $products->filter($isDrink)->sortBy('selling_price')->values();
        $sides = $products->filter(fn (Product $p): bool => ! $isDrink($p) && (float) $p->selling_price < 15000)->sortBy('selling_price')->values();

        $main = $preferred->first(fn (Product $p): bool => ! $isDrink($p))
            ?? $mains->first()
            ?? $products->sortByDesc('selling_price')->first();
        $drink = $preferred->first(fn (Product $p): bool => $p->id !== $main->id && $isDrink($p))
            ?? $drinks->first(fn (Product $p): bool => $p->id !== $main->id)
            ?? $products->where('id', '!=', $main->id)->sortBy('selling_price')->first();
        $side = $preferred->first(fn (Product $p): bool => $p->id !== $main->id && $p->id !== $drink?->id)
            ?? $sides->where('id', '!=', $main->id)->where('id', '!=', $drink?->id)->first()
            ?? $products->where('id', '!=', $main->id)->where('id', '!=', $drink?->id)->first();

        if (! $main || ! $drink) {
            return null;
        }

        $mainPrice = (float) $main->selling_price;
        $mainHpp = (float) ($hppMap[$main->id]['hpp'] ?? 0);
        $drinkPrice = (float) $drink->selling_price;
        $drinkHpp = (float) ($hppMap[$drink->id]['hpp'] ?? 0);
        $sidePrice = $side ? (float) $side->selling_price : 8000.0;
        $sideHpp = $side ? (float) ($hppMap[$side->id]['hpp'] ?? 0) : 3500.0;

        $step = (int) config('serbai.business.price_rounding_step', 500);

        // Tier 1: Reguler (Main)
        $t1Price = $mainPrice;
        $t1Margin = max(0.0, round($t1Price - $mainHpp, 0));

        // Tier 2 (Decoy): Main + Drink sedikit di atas harga paket wajar agar terlihat dekat dengan Tier 3
        $t2Price = ceil(($mainPrice + $drinkPrice + 2000) / $step) * $step;
        $t2Margin = max(0.0, round($t2Price - ($mainHpp + $drinkHpp), 0));

        // Tier 3 (Target Utama AI): Main + Drink + Side hanya +Rp 2.000 dari Decoy namun margin Rp tertinggi
        $t3Raw = $t2Price + 2000;
        $t3Normal = $mainPrice + $drinkPrice + $sidePrice;
        $t3Price = min($t3Normal - 1000, $t3Raw);
        $t3Hpp = $mainHpp + $drinkHpp + $sideHpp;
        if ($t3Price <= $t3Hpp + 2000) {
            $t3Price = ceil(($t3Hpp * 1.45) / $step) * $step;
            $t2Price = max($t1Price + 2000, $t3Price - 2000);
            $t2Margin = max(0.0, round($t2Price - ($mainHpp + $drinkHpp), 0));
        }
        $t3Margin = max(0.0, round($t3Price - $t3Hpp, 0));

        $targetItems = [
            ['product_id' => $main->id, 'quantity' => 1, 'item_role' => 'target', 'name' => $main->name],
            ['product_id' => $drink->id, 'quantity' => 1, 'item_role' => 'item', 'name' => $drink->name],
        ];
        if ($side) {
            $targetItems[] = ['product_id' => $side->id, 'quantity' => 1, 'item_role' => 'item', 'name' => $side->name];
        }

        $diffFromDecoy = max(500, (int) round($t3Price - $t2Price));
        $monthlyPotential = round(max(1000, $t3Margin - $t1Margin) * 240, 0);

        return [
            'tier1' => [
                'badge' => 'Pilihan Dasar',
                'name' => 'Paket Reguler',
                'price' => $t1Price,
                'composition' => $main->name,
                'margin_rp' => $t1Margin,
            ],
            'tier2' => [
                'badge' => 'DECOY PRODUCT',
                'name' => 'Paket Plus',
                'price' => $t2Price,
                'composition' => $main->name.' + '.$drink->name,
                'margin_rp' => $t2Margin,
                'note' => 'Berfungsi sebagai pembanding harga',
            ],
            'tier3' => [
                'badge' => 'TARGET UTAMA AI',
                'name' => 'Paket Komplit Juara',
                'price' => $t3Price,
                'normal_price' => $t3Normal,
                'composition' => collect($targetItems)->pluck('name')->implode(' + '),
                'margin_rp' => $t3Margin,
                'diff_from_decoy' => $diffFromDecoy,
                'items' => $targetItems,
            ],
            'monthly_potential' => $monthlyPotential,
        ];
    }

    /**
     * @param  Collection<int, Product>  $products
     * @param  array<string, array<string, mixed>>  $hppMap
     * @param  Collection<string, mixed>  $sales30d
     * @return array<string, mixed>
     */
    private function buildHappyHourStrategy(Restaurant $restaurant, $products, array $hppMap, $sales30d, Carbon $now): array
    {
        $sales = Sale::forRestaurant($restaurant)
            ->where('status', SaleStatus::Paid)
            ->where('transaction_date', '>=', $now->copy()->subDays(30)->startOfDay())
            ->get(['transaction_date']);

        $hourBuckets = [];
        for ($h = 11; $h <= 19; $h++) {
            $hourBuckets[$h] = 0;
        }
        foreach ($sales as $sale) {
            $h = (int) $sale->transaction_date->copy()->timezone('Asia/Jakarta')->format('G');
            if ($h >= 11 && $h <= 19) {
                $hourBuckets[$h]++;
            }
        }

        // Cari jendela 3 jam paling sepi di rentang operasional (default 14..16 bila seimbang)
        $bestDeadStart = 14;
        $lowestWindowSum = PHP_INT_MAX;
        for ($h = 11; $h <= 17; $h++) {
            $windowSum = ($hourBuckets[$h] ?? 0) + ($hourBuckets[$h + 1] ?? 0) + ($hourBuckets[$h + 2] ?? 0);
            if ($windowSum < $lowestWindowSum) {
                $lowestWindowSum = $windowSum;
                $bestDeadStart = $h;
            }
        }
        $deadHours = [$bestDeadStart, $bestDeadStart + 1, $bestDeadStart + 2];
        $windowLabel = sprintf('%02d.00–%02d.00', $bestDeadStart, $bestDeadStart + 3);

        $peakAvg = max(1.0, collect($hourBuckets)->reject(fn ($v, $h) => in_array($h, $deadHours, true))->avg() ?: 1.0);
        $deadAvg = $lowestWindowSum / 3.0;
        $dropPercent = min(90, max(15, (int) round((1 - ($deadAvg / $peakAvg)) * 100)));

        $maxVal = max(1, max($hourBuckets));
        $bars = [];
        foreach ($hourBuckets as $hour => $count) {
            $bars[] = [
                'hour' => $hour,
                'count' => $count,
                'height_pct' => max(16, (int) round(($count / $maxVal) * 100)),
                'is_dead' => in_array($hour, $deadHours, true),
            ];
        }

        // Pilih camilan/lauk + minuman bermargin tinggi untuk paket Happy Hour
        $snack = $products->sortBy(fn (Product $p): int => (int) ($sales30d[$p->id] ?? 0))
            ->first(fn (Product $p): bool => ! str_contains(mb_strtolower($p->category?->name ?? ''), 'minum'))
            ?? $products->first();
        $drink = $products->filter(fn (Product $p): bool => str_contains(mb_strtolower($p->category?->name ?? ''), 'minum'))
            ->sortByDesc(fn (Product $p): float => (float) ($hppMap[$p->id]['margin'] ?? 0))
            ->first()
            ?? $products->where('id', '!=', $snack?->id)->first();

        $bundle = null;
        if ($snack && $drink) {
            $normal = (float) $snack->selling_price + (float) $drink->selling_price;
            $hpp = (float) ($hppMap[$snack->id]['hpp'] ?? 0) + (float) ($hppMap[$drink->id]['hpp'] ?? 0);
            $step = (int) config('serbai.business.price_rounding_step', 500);
            $promoPrice = max($hpp + 1500, floor(($normal * 0.88) / $step) * $step);
            $marginPct = $promoPrice > 0 ? (int) round((($promoPrice - $hpp) / $promoPrice) * 100) : 0;

            $bundle = [
                'name' => "Promo Happy Hour ({$windowLabel}): {$snack->name} + {$drink->name}",
                'composition' => "{$snack->name} + {$drink->name}",
                'normal_price' => $normal,
                'promo_price' => $promoPrice,
                'margin_percent' => $marginPct,
                'monthly_potential' => round(max(1500, $promoPrice - $hpp) * 120, 0),
                'items' => [
                    ['product_id' => $snack->id, 'quantity' => 1, 'item_role' => 'item'],
                    ['product_id' => $drink->id, 'quantity' => 1, 'item_role' => 'item'],
                ],
            ];
        }

        return [
            'window_label' => $windowLabel,
            'drop_percent' => $dropPercent,
            'bars' => $bars,
            'bundle' => $bundle,
        ];
    }

    /**
     * @param  Collection<int, Product>  $products
     * @param  array<string, array<string, mixed>>  $hppMap
     * @param  Collection<string, mixed>  $sales30d
     * @return array<int, array<string, mixed>>
     */
    private function buildPriceEvaluations(Restaurant $restaurant, $products, array $hppMap, $sales30d): array
    {
        $pendingPriceRecs = AiRecommendation::forRestaurant($restaurant)
            ->where('type', AiRecommendationType::PriceAdjustment)
            ->where('status', RecommendationStatus::Pending)
            ->get()
            ->keyBy(fn (AiRecommendation $r): string => (string) ($r->recommendation_data['product_id'] ?? ''));

        $rows = [];
        foreach ($products as $product) {
            $hpp = $hppMap[$product->id];
            $rec = $pendingPriceRecs->get($product->id);
            $suggested = $rec && isset($rec->recommendation_data['suggested_price'])
                ? (int) $rec->recommendation_data['suggested_price']
                : ($hpp['suggested_price'] ?? null);

            $currentPrice = (float) $product->selling_price;
            if ($suggested === null || $suggested <= $currentPrice) {
                // Jika belum ada yang underpriced secara absolut, cari menu terlaris yang bisa naik Rp 1.000-1.500 secara sehat
                if (! $rec && ! $hpp['is_below_target']) {
                    continue;
                }
                $suggested = (int) (ceil(($currentPrice + 1500) / 500) * 500);
            }

            $costSnapshot = $rec && $rec->cost_snapshot !== null ? (float) $rec->cost_snapshot : (float) $hpp['hpp'];
            $drift = $costSnapshot > 0 ? abs((float) $hpp['hpp'] - $costSnapshot) / $costSnapshot : 0.0;
            $isStale = $drift > 0.05;

            $monthlyQty = max(30, (int) ($sales30d[$product->id] ?? 0));
            $monthlyGain = round(($suggested - $currentPrice) * $monthlyQty, 0);

            $rows[] = [
                'product_id' => $product->id,
                'recommendation_id' => $rec?->id,
                'name' => $product->name,
                'monthly_qty' => $monthlyQty,
                'current_price' => $currentPrice,
                'suggested_price' => $suggested,
                'current_hpp' => (float) $hpp['hpp'],
                'cost_snapshot' => $costSnapshot,
                'is_stale' => $isStale,
                'current_margin_percent' => (int) round((float) $hpp['margin'] * 100),
                'projected_margin_percent' => $suggested > 0 ? (int) round((($suggested - (float) $hpp['hpp']) / $suggested) * 100) : 0,
                'monthly_gain' => $monthlyGain,
                'apply_url' => route('ai.strategy.apply-price', $product),
            ];
        }

        // Jika semua margin sudah sangat sehat, tampilkan 2 menu terlaris dengan simulasi optimasi +Rp 1.500
        if ($rows === []) {
            $topTwo = $products->sortByDesc(fn (Product $p): int => (int) ($sales30d[$p->id] ?? 0))->take(2);
            foreach ($topTwo as $product) {
                $hpp = $hppMap[$product->id];
                $currentPrice = (float) $product->selling_price;
                $suggested = (int) ($currentPrice + 1500);
                $monthlyQty = max(30, (int) ($sales30d[$product->id] ?? 0));

                $rows[] = [
                    'product_id' => $product->id,
                    'recommendation_id' => null,
                    'name' => $product->name,
                    'monthly_qty' => $monthlyQty,
                    'current_price' => $currentPrice,
                    'suggested_price' => $suggested,
                    'current_hpp' => (float) $hpp['hpp'],
                    'cost_snapshot' => (float) $hpp['hpp'],
                    'is_stale' => false,
                    'current_margin_percent' => (int) round((float) $hpp['margin'] * 100),
                    'projected_margin_percent' => $suggested > 0 ? (int) round((($suggested - (float) $hpp['hpp']) / $suggested) * 100) : 0,
                    'monthly_gain' => round(1500 * $monthlyQty, 0),
                    'apply_url' => route('ai.strategy.apply-price', $product),
                ];
            }
        }

        usort($rows, fn (array $a, array $b): int => $b['monthly_gain'] <=> $a['monthly_gain']);

        return array_slice($rows, 0, 3);
    }
}
