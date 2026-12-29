<?php

namespace App\Services\Ai;

use App\Enums\AiRecommendationType;
use App\Enums\CashCategory;
use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Enums\RecommendationStatus;
use App\Enums\SaleStatus;
use App\Models\AiRecommendation;
use App\Models\CashTransaction;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProfitTarget;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Models\User;
use App\Services\Catalog\HppCalculatorService;
use App\Services\Catalog\InventoryService;
use App\Services\Finance\CashflowService;
use App\Services\Finance\DashboardAnalyticsService;
use Carbon\Carbon;

class AgentToolRegistry
{
    public function __construct(
        public DashboardAnalyticsService $dashboardAnalytics,
        public HppCalculatorService $hppCalculator,
        public InventoryService $inventoryService,
        public BundleAnalyzerService $bundleAnalyzer,
        public IngredientSimulationService $simulationService,
    ) {}

    /**
     * 10 Function Declarations resmi untuk Gemini Function Calling (Read-Only + Safe Propose).
     *
     * @return array<int, array<string, mixed>>
     */
    public function declarations(): array
    {
        return [
            [
                'name' => 'query_sales_performance',
                'description' => 'Ambil data performa penjualan kasir nyata: omzet, jumlah invoice, rata-rata nota (AOV), Best Seller, Worst Seller, pola jam ramai vs sepi, perbandingan weekday vs weekend, dan transaksi void.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'period' => [
                            'type' => 'STRING',
                            'description' => 'Periode analisis: today, 7d, atau month (default month).',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'query_cashflow_and_target',
                'description' => 'Ambil ringkasan arus kas nyata (kas masuk, kas keluar, saldo akhir, margin kas kotor & bersih, pengeluaran terbesar per kategori, prime cost) serta progres target profit bulanan.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'period' => [
                            'type' => 'STRING',
                            'description' => 'Periode: today, 7d, atau month (default month).',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'list_products_with_hpp',
                'description' => 'Daftar seluruh menu aktif beserta harga jual, HPP efektif (termasuk waste_rate, kemasan, TK, overhead, porsi/batch), laba/porsi, margin %, markup %, Harga Saran (pembulatan Rp 500), dan BEP.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'get_product_recipe_detail',
                'description' => 'Detail komposisi resep BOM untuk 1 produk termasuk takaran bahan, harga efektif per satuan setelah waste_rate, dan subtotal biaya tiap bahan.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'product_name' => [
                            'type' => 'STRING',
                            'description' => 'Nama produk yang ingin dicek resepnya.',
                        ],
                    ],
                    'required' => ['product_name'],
                ],
            ],
            [
                'name' => 'detect_ingredient_anomalies',
                'description' => 'Deteksi bahan baku stok kritis/menipis, lonjakan harga >15%, riwayat perubahan harga, tingkat susut (waste_rate), dan skor kualitas bahan.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'analyze_bundle_pairs',
                'description' => 'Analisis pasangan menu Support & Lift serta Best+Worst Seller untuk menyusun rekomendasi promo bundling bermargin aman.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'min_margin' => [
                            'type' => 'NUMBER',
                            'description' => 'Batas margin minimum paket bundling (0.30 = 30%).',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'run_ingredient_simulation',
                'description' => 'Hitung simulasi skor 0-100 dan dampak HPP sebelum vs sesudah untuk bahan alternatif pada suatu bahan baku toko.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'ingredient_name' => ['type' => 'STRING', 'description' => 'Nama bahan baku asli di toko.'],
                        'alternative_name' => ['type' => 'STRING', 'description' => 'Nama alternatif/kombinasi bahan.'],
                        'estimated_price_per_unit' => ['type' => 'NUMBER', 'description' => 'Harga alternatif per 1 satuan dasar bahan (gram/ml/pcs).'],
                        'quality_score' => ['type' => 'NUMBER', 'description' => 'Perkiraan skor kualitas 1 sampai 10.'],
                    ],
                    'required' => ['ingredient_name', 'alternative_name', 'estimated_price_per_unit', 'quality_score'],
                ],
            ],
            [
                'name' => 'simulate_delivery_price',
                'description' => 'Hitung harga tayang dan harga coret di aplikasi ojek online pihak ketiga (GoFood/GrabFood/ShopeeFood) berdasarkan target penerimaan bersih, persentase komisi ojol, diskon promo ojol, dan biaya bungkus.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'target_net_revenue' => ['type' => 'NUMBER', 'description' => 'Target penerimaan bersih per porsi yang ingin diterima restoran sebelum komisi dan diskon (Rp).'],
                        'commission_percent' => ['type' => 'NUMBER', 'description' => 'Persentase komisi aplikasi ojol yang diberikan Owner (misal 20 untuk 20%). Jangan memakai tarif contoh sebagai asumsi.'],
                        'discount_percent' => ['type' => 'NUMBER', 'description' => 'Persentase diskon promo ojol (misal 15 untuk 15%, default 0).'],
                        'packaging_extra' => ['type' => 'NUMBER', 'description' => 'Tambahan biaya bungkus takeaway (Rp, default 0).'],
                    ],
                    'required' => ['target_net_revenue', 'commission_percent'],
                ],
            ],
            [
                'name' => 'render_analytics_widget',
                'description' => 'Tampilkan kartu widget analitik visual (seperti Top 3 Best Seller vs Worst Seller) di dalam balasan chatbot.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'widget_type' => [
                            'type' => 'STRING',
                            'description' => 'Jenis widget: sales_ranking, ingredient_alerts, atau price_history.',
                        ],
                        'ingredient_name' => [
                            'type' => 'STRING',
                            'description' => 'Nama bahan untuk widget tren harga (wajib jika widget_type=price_history).',
                        ],
                    ],
                    'required' => ['widget_type'],
                ],
            ],
            [
                'name' => 'propose_bundling_promo',
                'description' => 'Ajukan 1 draf promo bundling baru ke antrean persetujuan Owner (status pending, tunduk batas maksimal 5 slot pending). Tidak pernah langsung mengaktifkan promo.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'title' => ['type' => 'STRING', 'description' => 'Nama paket promo bundling.'],
                        'explanation' => ['type' => 'STRING', 'description' => 'Alasan singkat berbasis data nyata.'],
                        'strategy_tag' => ['type' => 'STRING', 'description' => 'Label strategi (misal Best + Worst Seller).'],
                        'promo_price' => ['type' => 'NUMBER', 'description' => 'Harga jual bundling yang diusulkan (Rp).'],
                        'product_names' => [
                            'type' => 'ARRAY',
                            'items' => ['type' => 'STRING'],
                            'description' => 'Daftar nama produk menu toko yang masuk paket.',
                        ],
                    ],
                    'required' => ['title', 'explanation', 'promo_price', 'product_names'],
                ],
            ],
        ];
    }

    /**
     * Mengeksekusi tool secara terisolasi per restaurant_id.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function execute(Restaurant $restaurant, User $user, string $toolName, array $args = []): array
    {
        return match ($toolName) {
            'query_sales_performance' => $this->querySalesPerformance($restaurant, (string) ($args['period'] ?? 'month')),
            'query_cashflow_and_target' => $this->queryCashflowAndTarget($restaurant, (string) ($args['period'] ?? 'month')),
            'list_products_with_hpp' => $this->listProductsWithHpp($restaurant),
            'get_product_recipe_detail' => $this->getProductRecipeDetail($restaurant, (string) ($args['product_name'] ?? '')),
            'detect_ingredient_anomalies' => $this->detectIngredientAnomalies($restaurant),
            'analyze_bundle_pairs' => $this->bundleAnalyzer->analyze($restaurant, (float) ($args['min_margin'] ?? 0.30)),
            'run_ingredient_simulation' => $this->runIngredientSimulation($restaurant, $args),
            'simulate_delivery_price' => $this->simulateDeliveryPrice($args),
            'render_analytics_widget' => $this->buildWidgetPayload($restaurant, (string) ($args['widget_type'] ?? 'sales_ranking'), $args),
            'propose_bundling_promo' => $this->proposeBundlingPromo($restaurant, $user, $args),
            default => ['error' => "Tool '{$toolName}' tidak tersedia."],
        };
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolvePeriodRange(string $period): array
    {
        $now = Carbon::now('Asia/Jakarta');

        return match ($period) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            '7d' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function querySalesPerformance(Restaurant $restaurant, string $period): array
    {
        [$start, $end] = $this->resolvePeriodRange($period);

        $allSales = Sale::forRestaurant($restaurant)
            ->whereBetween('transaction_date', [$start, $end])
            ->get();

        $paidSales = $allSales->where('status', SaleStatus::Paid);
        $voidSales = $allSales->where('status', SaleStatus::Void);

        $totalRevenue = round((float) $paidSales->sum('grand_total'), 2);
        $txCount = $paidSales->count();
        $aov = $txCount > 0 ? round($totalRevenue / $txCount, 2) : 0.0;

        // Pola jam transaksi (WIB) untuk analisis peak vs dead hours
        $byHour = [];
        $weekdayTotal = 0.0;
        $weekendTotal = 0.0;
        foreach ($paidSales as $sale) {
            $local = $sale->transaction_date->copy()->timezone('Asia/Jakarta');
            $hour = (int) $local->format('G');
            $byHour[$hour] = ($byHour[$hour] ?? 0) + 1;

            if ($local->isWeekend()) {
                $weekendTotal += (float) $sale->grand_total;
            } else {
                $weekdayTotal += (float) $sale->grand_total;
            }
        }
        ksort($byHour);

        $performance = $this->dashboardAnalytics->menuPerformance($restaurant, $start, $end, 5);

        return [
            'period' => $period,
            'date_range' => $start->toDateString().' s/d '.$end->toDateString(),
            'total_revenue' => $totalRevenue,
            'paid_transactions' => $txCount,
            'average_order_value' => $aov,
            'void_transactions' => $voidSales->count(),
            'void_amount' => round((float) $voidSales->sum('grand_total'), 2),
            'weekday_revenue' => round($weekdayTotal, 2),
            'weekend_revenue' => round($weekendTotal, 2),
            'transactions_by_hour_wib' => $byHour,
            'best_sellers' => $performance['best_sellers'],
            'worst_sellers' => $performance['worst_sellers'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function queryCashflowAndTarget(Restaurant $restaurant, string $period): array
    {
        [$start, $end] = $this->resolvePeriodRange($period);

        $txs = CashTransaction::forRestaurant($restaurant)
            ->where('status', CashTransactionStatus::Posted)
            ->whereBetween('transaction_date', [$start, $end])
            ->get();

        $priorTxs = CashTransaction::forRestaurant($restaurant)
            ->where('status', CashTransactionStatus::Posted)
            ->where('transaction_date', '<', $start)
            ->get(['type', 'amount']);
        $priorIn = (float) $priorTxs->where('type', CashTransactionType::In)->sum('amount');
        $priorOut = (float) $priorTxs->where('type', CashTransactionType::Out)->sum('amount');
        $periodOpeningBalance = round((float) $restaurant->opening_cash_balance + $priorIn - $priorOut, 2);

        $summary = CashflowService::summarize($txs, $periodOpeningBalance);

        $expenseByCategory = [];
        foreach ($txs->where('type', CashTransactionType::Out) as $tx) {
            $label = $tx->category->label();
            $expenseByCategory[$label] = round(($expenseByCategory[$label] ?? 0.0) + (float) $tx->amount, 2);
        }
        arsort($expenseByCategory);

        $laborTotal = round((float) $txs->where('type', CashTransactionType::Out)->where('category', CashCategory::Gaji)->sum('amount'), 2);
        $foodCost = (float) $summary['raw_materials'];
        $primeCost = round($foodCost + $laborTotal, 2);

        $activeTarget = ProfitTarget::forRestaurant($restaurant)->latest('end_date')->first();
        $targetInfo = null;
        if ($activeTarget) {
            $dashboard = $this->dashboardAnalytics->build($restaurant, $activeTarget->start_date, $activeTarget->end_date);
            $achieved = (float) $dashboard['kpis']['estimated_gross_profit'];
            $targetAmt = (float) $activeTarget->target_amount;
            $remaining = max(0.0, round($targetAmt - $achieved, 2));
            $daysLeft = max(1, (int) now('Asia/Jakarta')->startOfDay()->diffInDays($activeTarget->end_date->copy()->endOfDay(), false) + 1);

            $targetInfo = [
                'target_amount' => $targetAmt,
                'achieved_profit' => $achieved,
                'progress_percent' => $targetAmt > 0 ? round(($achieved / $targetAmt) * 100, 1) : 0.0,
                'remaining_profit' => $remaining,
                'days_left' => $daysLeft,
                'needed_per_day' => round($remaining / $daysLeft, 2),
            ];
        }

        return [
            'period' => $period,
            'cash_summary' => $summary,
            'expense_by_category' => $expenseByCategory,
            'food_cost' => $foodCost,
            'labor_cost' => $laborTotal,
            'prime_cost' => $primeCost,
            'prime_cost_ratio' => $summary['sales'] > 0 ? round($primeCost / $summary['sales'], 4) : 0.0,
            'profit_target' => $targetInfo,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function listProductsWithHpp(Restaurant $restaurant): array
    {
        $products = Product::forRestaurant($restaurant)
            ->where('is_active', true)
            ->with(['category:id,name', 'recipes.ingredient'])
            ->orderBy('name')
            ->get();

        $rows = [];
        foreach ($products as $product) {
            $calc = $this->hppCalculator->calculateProduct($product);
            $calc['category'] = $product->category?->name ?? 'Menu';
            unset($calc['items']);
            $rows[] = $calc;
        }

        return ['products' => $rows, 'count' => count($rows)];
    }

    /**
     * @return array<string, mixed>
     */
    private function getProductRecipeDetail(Restaurant $restaurant, string $productName): array
    {
        $product = Product::forRestaurant($restaurant)
            ->where('name', 'like', '%'.trim($productName).'%')
            ->with('recipes.ingredient')
            ->first();

        if (! $product) {
            return ['error' => "Produk '{$productName}' tidak ditemukan."];
        }

        return $this->hppCalculator->calculateProduct($product);
    }

    /**
     * @return array<string, mixed>
     */
    private function detectIngredientAnomalies(Restaurant $restaurant): array
    {
        $alerts = $this->inventoryService->getAlerts($restaurant);

        $cutoff = now('Asia/Jakarta')->subMonths(3)->startOfDay();
        $ingredients = Ingredient::forRestaurant($restaurant)
            ->with(['priceHistories' => fn ($q) => $q->where('recorded_at', '>=', $cutoff)->orderBy('recorded_at')])
            ->orderByDesc('waste_rate')
            ->get()
            ->map(function (Ingredient $i): array {
                $recentHistories = $i->priceHistories->sortBy('recorded_at')->values();
                if ($recentHistories->count() > 12) {
                    $recentHistories = $recentHistories->slice(-12)->values();
                }

                return [
                    'id' => $i->id,
                    'name' => $i->name,
                    'brand' => $i->brand,
                    'unit' => $i->unit,
                    'stock' => (float) $i->stock,
                    'minimum_stock' => (float) $i->minimum_stock,
                    'current_price_per_unit' => (float) $i->current_price,
                    'waste_rate_percent' => round((float) $i->waste_rate * 100, 1),
                    'quality_score' => (float) $i->quality_score,
                    'recent_prices' => $recentHistories->map(fn ($h): array => [
                        'date' => $h->recorded_at->toDateString(),
                        'price' => (float) $h->price,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();

        $threeMonthTrends = collect($ingredients)->map(function (array $ingredient): array {
            $prices = collect($ingredient['recent_prices']);
            $first = $prices->first();
            $latest = $prices->last();
            $firstPrice = (float) ($first['price'] ?? 0);
            $latestPrice = (float) ($latest['price'] ?? $ingredient['current_price_per_unit']);

            return [
                'ingredient_id' => $ingredient['id'],
                'name' => $ingredient['name'],
                'unit' => $ingredient['unit'],
                'first_price' => $firstPrice,
                'latest_price' => $latestPrice,
                'change_ratio' => $firstPrice > 0 ? round(($latestPrice - $firstPrice) / $firstPrice, 4) : 0.0,
                'chart_labels' => $prices->pluck('date')->all(),
                'chart_values' => $prices->pluck('price')->all(),
            ];
        })->filter(fn (array $trend): bool => count($trend['chart_labels']) >= 2)->values()->all();

        return [
            'alerts' => $alerts,
            'period' => '3_months',
            'ingredients' => $ingredients,
            'three_month_trends' => $threeMonthTrends,
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function runIngredientSimulation(Restaurant $restaurant, array $args): array
    {
        $name = trim((string) ($args['ingredient_name'] ?? ''));
        $ingredient = Ingredient::forRestaurant($restaurant)
            ->where('name', 'like', '%'.$name.'%')
            ->first();

        if (! $ingredient) {
            return ['error' => "Bahan baku '{$name}' tidak ditemukan di inventori toko."];
        }

        return $this->simulationService->simulate($restaurant, $ingredient, [
            'alternative_name' => (string) ($args['alternative_name'] ?? 'Alternatif Ekonomis'),
            'estimated_price_per_unit' => (float) ($args['estimated_price_per_unit'] ?? $ingredient->current_price),
            'quality_score' => (float) ($args['quality_score'] ?? 8.0),
        ]);
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function simulateDeliveryPrice(array $args): array
    {
        $targetNet = max(0.0, (float) ($args['target_net_revenue'] ?? 0));
        $packagingExtra = max(0.0, (float) ($args['packaging_extra'] ?? 0));
        $commissionRaw = $args['commission_percent'] ?? null;
        $discountRaw = $args['discount_percent'] ?? null;

        if ($targetNet <= 0 || $commissionRaw === null) {
            return [
                'status' => 'needs_input',
                'message' => 'Lengkapi target penerimaan bersih per porsi dan persentase komisi aplikasi untuk menghitung harga tayang ojol.',
                'required_fields' => ['target_net_revenue', 'commission_percent'],
                'optional_fields' => ['discount_percent', 'packaging_extra'],
            ];
        }

        $targetNetWithPackaging = $targetNet + $packagingExtra;
        $commissionRate = max(0.0, min(0.60, ((float) $commissionRaw) / 100));
        $discountRate = max(0.0, min(0.70, ((float) ($discountRaw ?? 0)) / 100));

        $displayPrice = HppCalculatorService::onlineDeliveryPrice($targetNetWithPackaging, $commissionRate, $discountRate, 100);
        $afterDiscount = $displayPrice !== null ? round($displayPrice * (1 - $discountRate)) : null;

        return [
            'status' => 'calculated',
            'note' => 'PAK-AI gratis Rp 0 dan tidak memotong penjualan POS. Simulasi ini khusus untuk aplikasi ojol pihak ketiga.',
            'target_net_per_portion' => round($targetNet, 2),
            'packaging_extra' => round($packagingExtra, 2),
            'target_net_with_packaging' => round($targetNetWithPackaging, 2),
            'commission_percent' => round($commissionRate * 100, 1),
            'discount_percent' => round($discountRate * 100, 1),
            'recommended_display_price' => $displayPrice,
            'price_after_discount' => $afterDiscount,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildWidgetPayload(Restaurant $restaurant, string $widgetType, array $args = []): array
    {
        if ($widgetType === 'price_history') {
            $ingredientName = trim((string) ($args['ingredient_name'] ?? ''));
            $anomalies = $this->detectIngredientAnomalies($restaurant);
            $ingredients = collect($anomalies['ingredients'] ?? []);

            $ingredient = $ingredientName !== ''
                ? $ingredients->first(fn (array $item): bool => str_contains(mb_strtolower($item['name']), mb_strtolower($ingredientName)))
                : $ingredients->first();

            if (! $ingredient) {
                return [
                    'widget_type' => 'price_history',
                    'error' => 'Riwayat harga bahan tidak ditemukan.',
                    'chart_labels' => [],
                    'chart_values' => [],
                ];
            }

            $series = collect($ingredient['recent_prices'])->sortBy('date')->values();

            return [
                'widget_type' => 'price_history',
                'ingredient_name' => $ingredient['name'],
                'unit' => $ingredient['unit'],
                'chart_labels' => $series->pluck('date')->all(),
                'chart_values' => $series->pluck('price')->all(),
            ];
        }

        if ($widgetType === 'ingredient_alerts') {
            $alerts = $this->inventoryService->getAlerts($restaurant);

            return [
                'widget_type' => 'ingredient_alerts',
                'low_stock' => array_slice($alerts['low_stock'], 0, 4),
                'price_spikes' => array_slice($alerts['price_spikes'], 0, 4),
            ];
        }

        $now = Carbon::now('Asia/Jakarta');
        $perf = $this->dashboardAnalytics->menuPerformance(
            $restaurant,
            $now->copy()->startOfMonth(),
            $now->copy()->endOfMonth(),
            3
        );

        return [
            'widget_type' => 'sales_ranking',
            'best_sellers' => array_map(fn (array $r): array => [
                'name' => $r['name'],
                'qty' => $r['quantity_sold'],
                'revenue' => $r['revenue'],
            ], $perf['best_sellers']),
            'worst_sellers' => array_map(fn (array $r): array => [
                'name' => $r['name'],
                'qty' => $r['quantity_sold'],
                'revenue' => $r['revenue'],
            ], $perf['worst_sellers']),
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function proposeBundlingPromo(Restaurant $restaurant, User $user, array $args): array
    {
        $maxSlots = (int) config('pakai.ai.max_pending_promo_recommendations', 5);
        $pendingCount = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count();

        if ($pendingCount >= $maxSlots) {
            return [
                'status' => 'quota_full',
                'pending_count' => $pendingCount,
                'max_slots' => $maxSlots,
                'message' => "Antrean rekomendasi promo sudah penuh ({$pendingCount}/{$maxSlots}). Setujui atau tolak salah satu rekomendasi dulu.",
            ];
        }

        $productNames = array_values(array_filter(
            array_map(fn (mixed $name): string => trim((string) $name), (array) ($args['product_names'] ?? [])),
            fn (string $name): bool => $name !== ''
        ));

        if ($productNames === []) {
            return ['error' => 'Daftar product_names wajib diisi minimal 1 produk aktif.'];
        }

        $matched = Product::forRestaurant($restaurant)
            ->where('is_active', true)
            ->where(function ($query) use ($productNames): void {
                foreach ($productNames as $name) {
                    $query->orWhere('name', 'like', '%'.$name.'%');
                }
            })
            ->with('recipes.ingredient')
            ->get();

        if ($matched->isEmpty()) {
            return ['error' => 'Produk yang disebutkan tidak ditemukan dalam daftar menu aktif.'];
        }

        $normalPrice = (float) $matched->sum('selling_price');
        $totalHpp = 0.0;
        $items = [];
        foreach ($matched as $p) {
            $hppData = $this->hppCalculator->calculateProduct($p);
            $totalHpp += $hppData['hpp'];
            $items[] = [
                'product_id' => $p->id,
                'name' => $p->name,
                'quantity' => 1,
                'item_role' => 'item',
            ];
        }

        $rawPromoPrice = $args['promo_price'] ?? ($normalPrice * 0.88);
        $promoPrice = round((float) $rawPromoPrice, 2);
        if ($promoPrice <= 0) {
            return ['error' => 'promo_price wajib lebih dari Rp 0.'];
        }

        $estimatedMargin = round(($promoPrice - $totalHpp) / $promoPrice, 4);
        $minMargin = max(0.0, min(0.90, (float) ($args['min_margin'] ?? 0.30)));
        if ($estimatedMargin < $minMargin) {
            $minSafePrice = HppCalculatorService::suggestedPrice($totalHpp, $minMargin, 500);

            return [
                'status' => 'margin_too_low',
                'estimated_margin' => $estimatedMargin,
                'min_margin' => $minMargin,
                'total_hpp' => round($totalHpp, 2),
                'min_safe_price' => $minSafePrice,
                'message' => 'Harga bundling ditolak karena margin terlalu tipis. Gunakan minimal Rp '.number_format((int) $minSafePrice, 0, ',', '.').'.',
            ];
        }

        $rec = AiRecommendation::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $user->id,
            'type' => AiRecommendationType::Bundling,
            'status' => RecommendationStatus::Pending,
            'title' => trim((string) ($args['title'] ?? 'Paket Bundling Hemat AI')),
            'explanation' => trim((string) ($args['explanation'] ?? 'Usulan bundling berbasis data transaksi toko.')),
            'recommendation_data' => [
                'strategy_tag' => trim((string) ($args['strategy_tag'] ?? 'Rekomendasi Chatbot')),
                'normal_price' => round($normalPrice, 2),
                'promo_price' => $promoPrice,
                'estimated_margin' => $estimatedMargin,
                'items' => $items,
            ],
        ]);

        return [
            'status' => 'pending_owner_approval',
            'recommendation_id' => $rec->id,
            'pending_count' => $pendingCount + 1,
            'max_slots' => $maxSlots,
            'title' => $rec->title,
        ];
    }
}
