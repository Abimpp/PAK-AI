<?php

namespace App\Services\Ai;

use App\Enums\AiRecommendationType;
use App\Enums\CashCategory;
use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Enums\PromotionStatus;
use App\Enums\RecommendationStatus;
use App\Enums\SaleStatus;
use App\Models\AiRecommendation;
use App\Models\CashTransaction;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProfitTarget;
use App\Models\Promotion;
use App\Models\PurchaseDetail;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Models\SaleDetail;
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
        public SalesStrategyService $salesStrategy,
        public GeminiClientService $gemini,
    ) {}

    /**
     * 18 Function Declarations resmi untuk Gemini Function Calling (Read-Only + Safe Propose).
     *
     * @return array<int, array<string, mixed>>
     */
    public function declarations(): array
    {
        return [
            [
                'name' => 'query_sales_performance',
                'description' => 'Ambil data performa penjualan kasir nyata: omzet, invoice, AOV, Best/Worst Seller, jam ramai/sepi, weekday/weekend, transaksi void, Menu Engineering, menu untung tipis, kandidat discontinue, dan data grafik 10 menu teratas.',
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
                'description' => 'Ambil analisis keuangan aktual: kas masuk/keluar dan saldo periode, margin kas, pengeluaran per kategori, prive/cicilan, progres target dan estimasi porsi tersisa, BEP gabungan, serta simulasi P&L jika omzet turun 20%.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'period' => [
                            'type' => 'STRING',
                            'description' => 'Periode: today, 7d (7 hari terakhir), week (minggu kalender), month, atau 30d (default month).',
                        ],
                        'target_amount' => [
                            'type' => 'NUMBER',
                            'description' => 'Nominal target laba dalam Rupiah jika Owner menyebut target tertentu.',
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
                            'description' => 'Jenis widget: sales_ranking, ingredient_alerts, price_history, cashflow, atau menu_comparison.',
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
            [
                'name' => 'query_promotions_and_effectiveness',
                'description' => 'Ambil daftar promo/bundling yang sedang aktif atau terjadwal, status antrean persetujuan rekomendasi AI (maks 5 pending), serta analisis efektivitas diskon & promo terhadap omzet dan AOV dari data transaksi kasir pada periode tertentu.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'period' => [
                            'type' => 'STRING',
                            'description' => 'Periode evaluasi efektivitas diskon/promo: today, 7d, week, month, last_month, atau 30d (default month).',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'simulate_bundle_margin',
                'description' => 'Hitung simulasi harga promo, total HPP, margin Rupiah, margin %, dan batas aman margin >= 30% untuk kombinasi menu tertentu atau program loyalitas (misal diskon 10% atau beli 5 gratis 1 / diskon efektif 16.67%).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'product_names' => [
                            'type' => 'ARRAY',
                            'items' => ['type' => 'STRING'],
                            'description' => 'Daftar nama produk menu toko yang akan disimulasikan.',
                        ],
                        'discount_percent' => [
                            'type' => 'NUMBER',
                            'description' => 'Persentase diskon dari harga normal (misal 10 untuk 10%, atau 16.67 untuk beli 5 gratis 1).',
                        ],
                        'promo_price' => [
                            'type' => 'NUMBER',
                            'description' => 'Harga promo paket secara eksplisit dalam Rupiah (opsional, menimpa discount_percent jika diisi > 0).',
                        ],
                        'min_margin_percent' => [
                            'type' => 'NUMBER',
                            'description' => 'Batas minimum margin aman dalam persen (default 30).',
                        ],
                    ],
                    'required' => ['product_names'],
                ],
            ],
            [
                'name' => 'generate_decoy_pricing',
                'description' => 'Susun strategi Decoy Pricing 3 tier (Pilihan Dasar, Decoy Product, dan Target Utama AI) beserta HPP, harga saran, dan margin Rp per tier dari menu toko.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'product_names' => [
                            'type' => 'ARRAY',
                            'items' => ['type' => 'STRING'],
                            'description' => 'Nama menu utama/minuman yang ingin dijadikan acuan 3 tier (opsional, misal ["Ayam Geprek", "Es Teh"]).',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'forecast_ingredient_purchase',
                'description' => 'Hitung perkiraan kebutuhan belanja bahan baku dan estimasi biayanya untuk beberapa hari ke depan berdasarkan rata-rata penjualan POS aktual, persentase kenaikan penjualan (misal +30% akhir pekan), resep BOM, dan stok bahan saat ini.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'growth_percent' => [
                            'type' => 'NUMBER',
                            'description' => 'Persentase kenaikan penjualan dibanding rata-rata harian biasa (default 30).',
                        ],
                        'days' => [
                            'type' => 'INTEGER',
                            'description' => 'Jumlah hari proyeksi belanja (default 2 untuk akhir pekan).',
                        ],
                        'lookback_days' => [
                            'type' => 'INTEGER',
                            'description' => 'Jumlah hari histori POS untuk menghitung rata-rata harian (default 30).',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'query_inventory_and_waste_summary',
                'description' => 'Ambil ringkasan stok menipis, estimasi teoritis kerugian food waste dari waste_rate dan pemakaian POS, patokan harga beli bahan terakhir dari purchase_details, serta status ketersediaan data supplier.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'period' => [
                            'type' => 'STRING',
                            'description' => 'Periode estimasi waste: today, 7d, week, month, last_month, atau 30d (default month).',
                        ],
                        'ingredient_filter' => [
                            'type' => 'STRING',
                            'description' => 'Filter opsional nama bahan tertentu (misal ayam atau minyak).',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'research_market_and_trends',
                'description' => 'Lakukan riset harga pasaran menu, tren kuliner viral Indonesia, atau kompetitor lokal via Google Search Grounding dan kembalikan ringkasan serta daftar sumber tautan terverifikasi.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => [
                            'type' => 'STRING',
                            'description' => 'Topik riset pasar/tren/kompetitor yang ingin dicari (misal "harga pasaran ayam sambal matah Indonesia").',
                        ],
                        'include_store_location' => [
                            'type' => 'BOOLEAN',
                            'description' => 'Sertakan alamat/kota restoran dari profil bila tersedia (default true).',
                        ],
                    ],
                    'required' => ['query'],
                ],
            ],
            [
                'name' => 'calculate_umkm_tax_estimate',
                'description' => 'Hitung simulasi PPh Final UMKM 0,5% berdasarkan omzet POS aktual periode tertentu dan akumulasi omzet tahun berjalan (YTD) termasuk catatan batas Rp 500 juta/tahun untuk Wajib Pajak Orang Pribadi. Bukan nasihat pajak resmi.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'period' => [
                            'type' => 'STRING',
                            'description' => 'Periode omzet yang ingin disimulasikan: today, 7d, week, month, last_month, atau 30d (default month).',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'evaluate_branch_expansion',
                'description' => 'Evaluasi kesiapan membuka cabang kedua berdasarkan saldo kas aktual, tren arus kas operasional 3 bulan terakhir, dan simulasi BEP serta payback period cabang baru.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'estimated_capex' => [
                            'type' => 'NUMBER',
                            'description' => 'Perkiraan modal investasi awal cabang baru dalam Rupiah (opsional).',
                        ],
                        'estimated_monthly_fixed_cost' => [
                            'type' => 'NUMBER',
                            'description' => 'Perkiraan biaya tetap bulanan cabang baru dalam Rupiah (opsional).',
                        ],
                    ],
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
            'query_cashflow_and_target' => $this->queryCashflowAndTarget(
                $restaurant,
                (string) ($args['period'] ?? 'month'),
                isset($args['target_amount']) ? max(0.0, (float) $args['target_amount']) : null,
            ),
            'list_products_with_hpp' => $this->listProductsWithHpp($restaurant),
            'get_product_recipe_detail' => $this->getProductRecipeDetail($restaurant, (string) ($args['product_name'] ?? '')),
            'detect_ingredient_anomalies' => $this->detectIngredientAnomalies($restaurant),
            'analyze_bundle_pairs' => $this->bundleAnalyzer->analyze($restaurant, (float) ($args['min_margin'] ?? 0.30)),
            'run_ingredient_simulation' => $this->runIngredientSimulation($restaurant, $args),
            'simulate_delivery_price' => $this->simulateDeliveryPrice($args),
            'render_analytics_widget' => $this->buildWidgetPayload($restaurant, (string) ($args['widget_type'] ?? 'sales_ranking'), $args),
            'propose_bundling_promo' => $this->proposeBundlingPromo($restaurant, $user, $args),
            'query_promotions_and_effectiveness' => $this->queryPromotionsAndEffectiveness($restaurant, (string) ($args['period'] ?? 'month')),
            'simulate_bundle_margin' => $this->simulateBundleMargin($restaurant, $args),
            'generate_decoy_pricing' => $this->generateDecoyPricing($restaurant, $args),
            'forecast_ingredient_purchase' => $this->forecastIngredientPurchase($restaurant, $args),
            'query_inventory_and_waste_summary' => $this->queryInventoryAndWasteSummary(
                $restaurant,
                (string) ($args['period'] ?? 'month'),
                isset($args['ingredient_filter']) ? (string) $args['ingredient_filter'] : null,
            ),
            'research_market_and_trends' => $this->researchMarketAndTrends($restaurant, $args),
            'calculate_umkm_tax_estimate' => $this->calculateUmkmTaxEstimate($restaurant, (string) ($args['period'] ?? 'month')),
            'evaluate_branch_expansion' => $this->evaluateBranchExpansion($restaurant, $args),
            default => ['error' => "Tool '{$toolName}' tidak tersedia."],
        };
    }

    /**
     * @param  array<int, int|float>  $values
     */
    private function median(array $values): float
    {
        $values = array_values(array_filter($values, fn ($value): bool => $value !== null));
        sort($values);
        $count = count($values);

        if ($count === 0) {
            return 0.0;
        }

        $middle = intdiv($count, 2);

        return $count % 2 === 1
            ? (float) $values[$middle]
            : ((float) $values[$middle - 1] + (float) $values[$middle]) / 2;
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
            'week' => [$now->copy()->startOfWeek(Carbon::MONDAY), $now->copy()->endOfWeek(Carbon::SUNDAY)],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            '30d' => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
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

        $transactionsByHour = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $transactionsByHour[$hour] = $byHour[$hour] ?? 0;
        }
        $peakHours = [];
        $deadHours = [];
        if ($txCount > 0) {
            $maxHourCount = max($transactionsByHour);
            $minHourCount = min(array_values($transactionsByHour));
            foreach ($transactionsByHour as $hour => $count) {
                if ($count === $maxHourCount) {
                    $peakHours[] = $hour;
                }
                if ($count === $minHourCount) {
                    $deadHours[] = $hour;
                }
            }
        }

        $performance = $this->dashboardAnalytics->menuPerformance($restaurant, $start, $end, 1000);
        $products = Product::forRestaurant($restaurant)
            ->where('is_active', true)
            ->with(['recipes.ingredient'])
            ->get();
        $hppByProduct = [];
        $marginByProduct = [];
        foreach ($products as $product) {
            $calculation = $this->hppCalculator->calculateProduct($product);
            $hppByProduct[$product->id] = (float) $calculation['hpp'];
            $marginByProduct[$product->id] = (float) $calculation['margin'];
        }

        $allPerformance = array_map(function (array $row) use ($hppByProduct, $marginByProduct): array {
            $hpp = $hppByProduct[$row['product_id']] ?? null;
            $margin = $marginByProduct[$row['product_id']] ?? null;

            return [
                ...$row,
                'hpp' => $hpp,
                'margin' => $margin,
                'profit_per_portion' => $hpp === null ? null : round((float) $row['selling_price'] - (float) $hpp, 2),
            ];
        }, array_merge($performance['best_sellers'], $performance['worst_sellers']));

        $uniquePerformance = [];
        foreach ($allPerformance as $row) {
            $uniquePerformance[$row['product_id']] = $row;
        }
        $allPerformance = array_values($uniquePerformance);

        $quantityMedian = $this->median(array_column($allPerformance, 'quantity_sold'));
        $marginValues = array_values(array_filter(array_column($allPerformance, 'margin'), fn ($value): bool => $value !== null));
        $marginMedian = $this->median($marginValues);

        $menuEngineering = [
            'Star' => [],
            'Plowhorse' => [],
            'Puzzle' => [],
            'Dog' => [],
        ];
        foreach ($allPerformance as $row) {
            $highQuantity = (int) $row['quantity_sold'] >= $quantityMedian;
            $highMargin = $row['margin'] !== null && (float) $row['margin'] >= $marginMedian;
            $category = $highQuantity && $highMargin
                ? 'Star'
                : ($highQuantity ? 'Plowhorse' : ($highMargin ? 'Puzzle' : 'Dog'));
            $menuEngineering[$category][] = $row;
        }

        $thinMarginBestSellers = array_values(array_filter(
            $performance['best_sellers'],
            fn (array $row): bool => $row['quantity_sold'] > 0
                && isset($marginByProduct[$row['product_id']])
        ));
        usort($thinMarginBestSellers, function (array $a, array $b) use ($marginByProduct): int {
            return $marginByProduct[$a['product_id']] <=> $marginByProduct[$b['product_id']]
                ?: $b['quantity_sold'] <=> $a['quantity_sold'];
        });
        $thinMarginBestSellers = array_slice(array_map(function (array $row) use ($hppByProduct, $marginByProduct): array {
            $hpp = $hppByProduct[$row['product_id']] ?? null;

            return [
                ...$row,
                'hpp' => $hpp,
                'margin' => $marginByProduct[$row['product_id']] ?? null,
                'profit_per_portion' => $hpp === null ? null : round((float) $row['selling_price'] - (float) $hpp, 2),
            ];
        }, $thinMarginBestSellers), 0, 5);

        $discontinueCandidates = array_values(array_filter(
            $performance['worst_sellers'],
            fn (array $row): bool => (int) $row['quantity_sold'] <= 1
        ));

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
            'transactions_by_hour_wib' => $transactionsByHour,
            'peak_hours_wib' => $peakHours,
            'dead_hours_wib' => $deadHours,
            'best_sellers' => $performance['best_sellers'],
            'worst_sellers' => $performance['worst_sellers'],
            'menu_engineering' => $menuEngineering,
            'best_sellers_with_thinnest_margin' => $thinMarginBestSellers,
            'discontinue_candidates' => $discontinueCandidates,
            'top_menus_chart' => array_map(fn (array $row): array => [
                'name' => $row['name'],
                'quantity_sold' => (int) $row['quantity_sold'],
                'revenue' => (float) $row['revenue'],
            ], array_slice($performance['best_sellers'], 0, 10)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function queryCashflowAndTarget(Restaurant $restaurant, string $period, ?float $requestedTarget = null): array
    {
        [$start, $end] = $this->resolvePeriodRange($period);

        $previousCashByType = CashTransaction::forRestaurant($restaurant)
            ->where('status', CashTransactionStatus::Posted)
            ->where('transaction_date', '<', $start)
            ->selectRaw('type, SUM(amount) as total')
            ->groupBy('type')
            ->pluck('total', 'type');
        $periodOpeningBalance = (float) $restaurant->opening_cash_balance
            + (float) ($previousCashByType[CashTransactionType::In->value] ?? 0)
            - (float) ($previousCashByType[CashTransactionType::Out->value] ?? 0);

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
        $nonOperatingOutflows = [];
        foreach ($txs->where('type', CashTransactionType::Out) as $tx) {
            $label = $tx->category->label();
            $expenseByCategory[$label] = round(($expenseByCategory[$label] ?? 0.0) + (float) $tx->amount, 2);

            if (! $tx->category->isOperatingExpense()) {
                $nonOperatingOutflows[$label] = round(($nonOperatingOutflows[$label] ?? 0.0) + (float) $tx->amount, 2);
            }
        }
        arsort($expenseByCategory);
        arsort($nonOperatingOutflows);

        $laborTotal = round((float) $txs->where('type', CashTransactionType::Out)->where('category', CashCategory::Gaji)->sum('amount'), 2);
        $foodCost = (float) $summary['raw_materials'];
        $primeCost = round($foodCost + $laborTotal, 2);

        $targetInfo = $this->buildProfitTarget($restaurant, $start, $end, $requestedTarget);

        [$monthStart, $monthEnd] = $this->resolvePeriodRange('month');
        $projectionEnd = now('Asia/Jakarta')->endOfDay();
        $monthObservedEnd = $projectionEnd->lt($monthEnd) ? $projectionEnd : $monthEnd;
        $monthMetrics = $this->salesProfitMetrics($restaurant, $monthStart, $monthObservedEnd);
        $profitProjection = $this->buildProfitProjection($restaurant, $monthStart, $monthObservedEnd, $monthMetrics);
        $breakEven = $this->buildRestaurantBreakEven($restaurant, $monthMetrics);

        return [
            'period' => $period,
            'date_range' => $start->toDateString().' s/d '.$end->toDateString(),
            'cash_summary' => $summary,
            'expense_by_category' => $expenseByCategory,
            'non_operating_outflows' => $nonOperatingOutflows,
            'food_cost' => $foodCost,
            'labor_cost' => $laborTotal,
            'prime_cost' => $primeCost,
            'prime_cost_ratio' => $summary['sales'] > 0 ? round($primeCost / $summary['sales'], 4) : 0.0,
            'profit_target' => $targetInfo,
            'restaurant_break_even' => $breakEven,
            'profit_projection_revenue_down_20_percent' => $profitProjection,
        ];
    }

    /**
     * @return array{
     *     revenue: float,
     *     cogs: float,
     *     gross_profit: float,
     *     portion_count: int,
     *     average_profit_per_portion: float,
     *     labor_included_in_hpp: float
     * }
     */
    private function salesProfitMetrics(Restaurant $restaurant, Carbon $start, Carbon $end): array
    {
        $sales = Sale::forRestaurant($restaurant)
            ->where('status', SaleStatus::Paid)
            ->whereBetween('transaction_date', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->with('details.product')
            ->get();

        $revenue = 0.0;
        $cogs = 0.0;
        $portions = 0;
        $laborIncludedInHpp = 0.0;
        foreach ($sales as $sale) {
            $revenue += (float) $sale->grand_total;
            foreach ($sale->details as $detail) {
                $quantity = (int) $detail->quantity;
                $cogs += (float) $detail->unit_cost * $quantity;
                $portions += $quantity;

                if ($detail->product) {
                    $batchPortions = max(1, (int) $detail->product->batch_portions);
                    $laborIncludedInHpp += (float) $detail->product->labor_cost / $batchPortions * $quantity;
                }
            }
        }

        $grossProfit = round($revenue - $cogs, 2);

        return [
            'revenue' => round($revenue, 2),
            'cogs' => round($cogs, 2),
            'gross_profit' => $grossProfit,
            'portion_count' => $portions,
            'average_profit_per_portion' => $portions > 0 ? round($grossProfit / $portions, 2) : 0.0,
            'labor_included_in_hpp' => round($laborIncludedInHpp, 2),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildProfitTarget(Restaurant $restaurant, Carbon $start, Carbon $end, ?float $requestedTarget): ?array
    {
        $activeTarget = ProfitTarget::forRestaurant($restaurant)
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->latest('end_date')
            ->first();

        if (! $activeTarget && $requestedTarget === null) {
            return null;
        }

        $targetStart = $activeTarget?->start_date ?? $start;
        $targetEnd = $activeTarget?->end_date ?? $end;
        $metrics = $this->salesProfitMetrics($restaurant, $targetStart, $targetEnd);
        $targetAmount = $requestedTarget ?? (float) $activeTarget->target_amount;
        $remaining = max(0.0, round($targetAmount - $metrics['gross_profit'], 2));
        $daysLeft = max(0, (int) now('Asia/Jakarta')->startOfDay()->diffInDays($targetEnd->copy()->endOfDay(), false) + 1);
        $additionalPortions = $remaining <= 0
            ? 0
            : ($metrics['average_profit_per_portion'] > 0
                ? (int) ceil($remaining / $metrics['average_profit_per_portion'])
                : null);

        return [
            'target_amount' => $targetAmount,
            'target_source' => $requestedTarget !== null ? 'permintaan_owner' : 'target_tersimpan',
            'start_date' => $targetStart->toDateString(),
            'end_date' => $targetEnd->toDateString(),
            'achieved_profit' => $metrics['gross_profit'],
            'progress_percent' => $targetAmount > 0 ? round(($metrics['gross_profit'] / $targetAmount) * 100, 1) : 0.0,
            'remaining_profit' => $remaining,
            'days_left' => $daysLeft,
            'needed_per_day' => $daysLeft > 0 ? round($remaining / $daysLeft, 2) : null,
            'average_profit_per_portion' => $metrics['average_profit_per_portion'],
            'additional_portions_to_target' => $additionalPortions,
            'portion_estimate_note' => $metrics['average_profit_per_portion'] > 0
                ? 'Estimasi memakai rata-rata laba kotor per porsi dari transaksi POS berbayar dalam periode target.'
                : 'Belum dapat menghitung porsi tambahan karena belum ada transaksi berbayar atau laba kotor rata-rata per porsi tidak positif.',
        ];
    }

    /**
     * @param  array{revenue: float, cogs: float, gross_profit: float, portion_count: int, average_profit_per_portion: float, labor_included_in_hpp: float}  $metrics
     * @return array<string, mixed>
     */
    private function buildProfitProjection(Restaurant $restaurant, Carbon $start, Carbon $end, array $metrics): array
    {
        $cashOut = CashTransaction::forRestaurant($restaurant)
            ->where('status', CashTransactionStatus::Posted)
            ->where('type', CashTransactionType::Out)
            ->whereBetween('transaction_date', [$start, $end])
            ->get(['category', 'amount']);
        $payrollCashOut = (float) $cashOut->where('category', CashCategory::Gaji)->sum('amount');
        $payrollNotInHpp = round(max(0.0, $payrollCashOut - $metrics['labor_included_in_hpp']), 2);
        $otherOperatingExpenses = round((float) $cashOut
            ->filter(fn (CashTransaction $tx): bool => $tx->category->isOperatingExpense()
                && ! in_array($tx->category, [CashCategory::BelanjaBahan, CashCategory::Gaji], true))
            ->sum('amount') + $payrollNotInHpp, 2);
        $projectedRevenue = round($metrics['revenue'] * 0.8, 2);
        $projectedCogs = round($metrics['cogs'] * 0.8, 2);
        $projectedProfit = round($projectedRevenue - $projectedCogs - $otherOperatingExpenses, 2);

        return [
            'period_start' => $start->toDateString(),
            'period_observed_through' => $end->toDateString(),
            'revenue_drop_percent' => 20,
            'base_revenue' => $metrics['revenue'],
            'base_cogs' => $metrics['cogs'],
            'base_payroll_not_in_hpp' => $payrollNotInHpp,
            'base_other_operating_expenses' => $otherOperatingExpenses,
            'base_operating_profit' => round($metrics['revenue'] - $metrics['cogs'] - $otherOperatingExpenses, 2),
            'projected_revenue' => $projectedRevenue,
            'projected_cogs' => $projectedCogs,
            'projected_payroll_not_in_hpp' => $payrollNotInHpp,
            'projected_other_operating_expenses' => $otherOperatingExpenses,
            'projected_operating_profit' => $projectedProfit,
            'projected_operating_margin' => $projectedRevenue > 0 ? round($projectedProfit / $projectedRevenue, 4) : 0.0,
            'assumptions' => [
                'biaya_hpp_berubah_sebanding_dengan_omzet',
                'belanja_bahan_tidak_dihitung_ganda_dengan_hpp_dan_gaji_dikurangi_estimasi_tenaga_kerja_yang_sudah_masuk_hpp',
                'biaya_operasional_di_luar_hpp_tetap',
                'estimasi_berdasarkan_performa_bulan_berjalan_bukan_laporan_akuntansi',
            ],
        ];
    }

    /**
     * @param  array{revenue: float, cogs: float, gross_profit: float, portion_count: int, average_profit_per_portion: float, labor_included_in_hpp: float}  $metrics
     * @return array<string, mixed>
     */
    private function buildRestaurantBreakEven(Restaurant $restaurant, array $metrics): array
    {
        $fixedCostValues = Product::forRestaurant($restaurant)
            ->where('is_active', true)
            ->get(['fixed_cost_monthly'])
            ->map(fn (Product $product): float => round((float) $product->fixed_cost_monthly, 2))
            ->filter(fn (float $cost): bool => $cost > 0)
            ->unique()
            ->values();
        $breakEven = [
            'status' => 'insufficient_data',
            'fixed_cost_monthly' => null,
            'average_profit_per_portion' => $metrics['average_profit_per_portion'],
            'required_portions_per_month' => null,
            'sales_portions_observed' => $metrics['portion_count'],
            'note' => null,
        ];

        if ($fixedCostValues->count() === 1 && $metrics['average_profit_per_portion'] > 0) {
            $fixedCost = (float) $fixedCostValues->first();

            return [
                'status' => 'estimated',
                'fixed_cost_monthly' => $fixedCost,
                'average_profit_per_portion' => $metrics['average_profit_per_portion'],
                'required_portions_per_month' => (int) ceil($fixedCost / $metrics['average_profit_per_portion']),
                'sales_portions_observed' => $metrics['portion_count'],
                'note' => 'BEP gabungan memakai satu nilai biaya tetap bulanan unik yang tercatat pada menu aktif dan rata-rata laba kotor per porsi POS. Pastikan biaya tetap tersebut mewakili total restoran, bukan nilai yang harus dijumlahkan per menu.',
            ];
        }

        if ($fixedCostValues->count() > 1) {
            $breakEven['status'] = 'ambiguous_fixed_cost';
            $breakEven['note'] = 'Biaya tetap bulanan berbeda antar menu. Sistem tidak menjumlahkannya karena data tidak menjelaskan apakah nilainya biaya bersama atau alokasi per menu.';
        } elseif ($metrics['average_profit_per_portion'] <= 0) {
            $breakEven['note'] = 'Belum dapat menghitung BEP karena rata-rata laba kotor per porsi tidak positif atau belum ada transaksi POS bulan ini.';
        } else {
            $breakEven['status'] = 'fixed_cost_not_configured';
            $breakEven['note'] = 'Isi biaya tetap bulanan pada menu aktif untuk menghitung BEP.';
        }

        return $breakEven;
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
            'note' => 'SERBAI gratis Rp 0 dan tidak memotong penjualan POS. Simulasi ini khusus untuk aplikasi ojol pihak ketiga.',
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
        if ($widgetType === 'menu_comparison') {
            $catalog = $this->listProductsWithHpp($restaurant);
            $products = array_map(fn (array $row): array => [
                'name' => $row['name'],
                'selling_price' => round((float) ($row['selling_price'] ?? 0), 2),
                'hpp' => round((float) ($row['hpp'] ?? 0), 2),
                'profit_per_portion' => round((float) ($row['profit_per_portion'] ?? 0), 2),
                'margin_percent' => round((float) ($row['margin_percent'] ?? 0), 2),
            ], $catalog['products'] ?? []);

            return [
                'widget_type' => 'menu_comparison',
                'products' => $products,
                'count' => count($products),
            ];
        }

        if ($widgetType === 'cashflow') {
            $series = $this->dashboardAnalytics->cashflowService->dailySeries($restaurant, 30);

            return [
                'widget_type' => 'cashflow',
                'period_days' => 30,
                'chart_labels' => $series['labels'],
                'chart_full_dates' => $series['full_dates'],
                'cash_in' => $series['cash_in'],
                'cash_out' => $series['cash_out'],
            ];
        }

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
        $maxSlots = (int) config('serbai.ai.max_pending_promo_recommendations', 5);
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

        $promoPrice = (float) ($args['promo_price'] ?? 0);
        if ($promoPrice <= 0) {
            $discountPct = max(0.0, min(90.0, (float) ($args['discount_percent'] ?? 12)));
            $promoPrice = $normalPrice * (1 - ($discountPct / 100));
        }
        $promoPrice = round($promoPrice, 2);
        $estimatedMargin = $promoPrice > 0 ? round(($promoPrice - $totalHpp) / $promoPrice, 4) : 0.0;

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
            'normal_price' => round($normalPrice, 2),
            'promo_price' => $promoPrice,
            'estimated_margin_percent' => round($estimatedMargin * 100, 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function queryPromotionsAndEffectiveness(Restaurant $restaurant, string $period): array
    {
        [$start, $end] = $this->resolvePeriodRange($period);
        $now = Carbon::now('Asia/Jakarta');

        $promotions = Promotion::forRestaurant($restaurant)
            ->with('details.product:id,name,selling_price')
            ->latest('created_at')
            ->get();

        $activePromotions = [];
        $otherPromotions = [];

        foreach ($promotions as $promo) {
            $isActiveNow = $promo->status === PromotionStatus::Approved
                && ($promo->start_date === null || $promo->start_date->lte($now))
                && ($promo->end_date === null || $promo->end_date->gte($now));

            $normalPrice = (float) $promo->details->sum(
                fn ($detail): float => (float) ($detail->product?->selling_price ?? 0) * max(1, (int) $detail->quantity)
            );

            $row = [
                'id' => $promo->id,
                'name' => $promo->name,
                'type' => $promo->type?->value ?? 'bundling',
                'source' => $promo->source?->value ?? 'manual',
                'status' => $promo->displayState(),
                'is_active_now' => $isActiveNow,
                'promo_price' => round((float) $promo->promo_price, 2),
                'normal_price' => round($normalPrice, 2),
                'start_date' => $promo->start_date?->timezone('Asia/Jakarta')->toDateString(),
                'end_date' => $promo->end_date?->timezone('Asia/Jakarta')->toDateString(),
                'items' => $promo->details->map(fn ($detail): array => [
                    'product_name' => $detail->product?->name ?? '-',
                    'quantity' => (int) $detail->quantity,
                    'role' => $detail->item_role?->value ?? 'item',
                ])->values()->all(),
            ];

            if ($isActiveNow) {
                $activePromotions[] = $row;
            } else {
                $otherPromotions[] = $row;
            }
        }

        $maxSlots = (int) config('serbai.ai.max_pending_promo_recommendations', 5);
        $pendingRecs = AiRecommendation::forRestaurant($restaurant)
            ->pendingPromoQueue()
            ->latest('created_at')
            ->get();

        $paidSales = Sale::forRestaurant($restaurant)
            ->where('status', SaleStatus::Paid)
            ->whereBetween('transaction_date', [$start, $end])
            ->get(['id', 'total', 'discount', 'grand_total']);

        $discountedSales = $paidSales->filter(fn (Sale $s): bool => (float) $s->discount > 0);
        $nonDiscountedSales = $paidSales->filter(fn (Sale $s): bool => (float) $s->discount <= 0);

        $promoDetailRows = SaleDetail::query()
            ->selectRaw('sale_details.promotion_id, promotions.name as promotion_name, SUM(sale_details.quantity) as units_sold, SUM(sale_details.subtotal) as revenue, SUM(sale_details.quantity * sale_details.unit_cost) as total_hpp')
            ->join('sales', 'sales.id', '=', 'sale_details.sale_id')
            ->leftJoin('promotions', 'promotions.id', '=', 'sale_details.promotion_id')
            ->where('sales.restaurant_id', $restaurant->id)
            ->where('sales.status', SaleStatus::Paid->value)
            ->whereBetween('sales.transaction_date', [$start, $end])
            ->whereNotNull('sale_details.promotion_id')
            ->groupBy('sale_details.promotion_id', 'promotions.name')
            ->get()
            ->map(function ($row): array {
                $rev = (float) $row->revenue;
                $hpp = (float) $row->total_hpp;

                return [
                    'promotion_id' => $row->promotion_id,
                    'promotion_name' => $row->promotion_name ?? 'Promo Terhapus',
                    'units_sold' => (int) $row->units_sold,
                    'revenue' => round($rev, 2),
                    'estimated_gross_profit' => round($rev - $hpp, 2),
                ];
            })
            ->values()
            ->all();

        $hasDiscountOrPromoData = $discountedSales->isNotEmpty() || $promoDetailRows !== [];

        return [
            'period' => $period,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'active_promotions_count' => count($activePromotions),
            'active_promotions' => $activePromotions,
            'inactive_or_scheduled_promotions' => array_slice($otherPromotions, 0, 10),
            'pending_ai_queue' => [
                'pending_count' => $pendingRecs->count(),
                'max_slots' => $maxSlots,
                'remaining_slots' => max(0, $maxSlots - $pendingRecs->count()),
                'items' => $pendingRecs->map(fn (AiRecommendation $rec): array => [
                    'id' => $rec->id,
                    'title' => $rec->title,
                    'strategy_tag' => $rec->recommendation_data['strategy_tag'] ?? '-',
                    'promo_price' => $rec->recommendation_data['promo_price'] ?? null,
                    'estimated_margin' => $rec->recommendation_data['estimated_margin'] ?? null,
                ])->values()->all(),
            ],
            'discount_and_promo_effectiveness' => [
                'has_discount_or_promo_data' => $hasDiscountOrPromoData,
                'paid_transactions_total' => $paidSales->count(),
                'paid_revenue_gross' => round((float) $paidSales->sum('total'), 2),
                'paid_revenue_net' => round((float) $paidSales->sum('grand_total'), 2),
                'discounted_transactions_count' => $discountedSales->count(),
                'discounted_revenue_net' => round((float) $discountedSales->sum('grand_total'), 2),
                'total_discount_given' => round((float) $discountedSales->sum('discount'), 2),
                'discounted_aov' => $discountedSales->count() > 0
                    ? round((float) $discountedSales->sum('grand_total') / $discountedSales->count(), 2)
                    : 0.0,
                'non_discounted_transactions_count' => $nonDiscountedSales->count(),
                'non_discounted_revenue_net' => round((float) $nonDiscountedSales->sum('grand_total'), 2),
                'non_discounted_aov' => $nonDiscountedSales->count() > 0
                    ? round((float) $nonDiscountedSales->sum('grand_total') / $nonDiscountedSales->count(), 2)
                    : 0.0,
                'promo_item_sales' => $promoDetailRows,
                'limitation_note' => $hasDiscountOrPromoData
                    ? null
                    : 'Belum ada transaksi kasir dengan diskon atau tag promotion_id pada periode ini sehingga dampak diskon terhadap omzet belum bisa dibandingkan dari histori periode tersebut.',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function simulateBundleMargin(Restaurant $restaurant, array $args): array
    {
        $rawNames = array_values(array_filter(array_map(
            fn ($v): string => trim((string) $v),
            (array) ($args['product_names'] ?? [])
        )));

        if ($rawNames === []) {
            return ['error' => 'Sebutkan minimal satu nama produk menu untuk disimulasikan.'];
        }

        $activeProducts = Product::forRestaurant($restaurant)
            ->where('is_active', true)
            ->with('recipes.ingredient')
            ->get();

        $matchedProducts = [];
        $unmatchedNames = [];
        $normalPrice = 0.0;
        $totalHpp = 0.0;

        foreach ($rawNames as $needle) {
            $lowerNeedle = mb_strtolower($needle);
            $product = $activeProducts->first(
                fn (Product $p): bool => mb_strtolower($p->name) === $lowerNeedle
            ) ?? $activeProducts->first(
                fn (Product $p): bool => str_contains(mb_strtolower($p->name), $lowerNeedle)
            );

            if (! $product) {
                $unmatchedNames[] = $needle;

                continue;
            }

            $hppData = $this->hppCalculator->calculateProduct($product);
            $sellingPrice = (float) $product->selling_price;
            $hpp = (float) $hppData['hpp'];

            $normalPrice += $sellingPrice;
            $totalHpp += $hpp;
            $matchedProducts[] = [
                'id' => $product->id,
                'name' => $product->name,
                'selling_price' => round($sellingPrice, 2),
                'hpp' => round($hpp, 2),
                'margin_percent' => $sellingPrice > 0 ? round((($sellingPrice - $hpp) / $sellingPrice) * 100, 2) : 0.0,
            ];
        }

        if ($matchedProducts === []) {
            return [
                'error' => 'Tidak ada produk yang cocok dengan menu aktif toko.',
                'unmatched_names' => $unmatchedNames,
            ];
        }

        $explicitPromoPrice = isset($args['promo_price']) ? (float) $args['promo_price'] : 0.0;
        $discountPercent = max(0.0, min(95.0, (float) ($args['discount_percent'] ?? 0.0)));
        $minMarginPercent = max(0.0, min(90.0, (float) ($args['min_margin_percent'] ?? 30.0)));

        $promoPrice = $explicitPromoPrice > 0
            ? round($explicitPromoPrice, 2)
            : round($normalPrice * (1 - ($discountPercent / 100)), 2);

        $discountAmount = round(max(0.0, $normalPrice - $promoPrice), 2);
        $effectiveDiscountPercent = $normalPrice > 0 ? round(($discountAmount / $normalPrice) * 100, 2) : 0.0;
        $estimatedProfit = round($promoPrice - $totalHpp, 2);
        $estimatedMarginPercent = $promoPrice > 0 ? round(($estimatedProfit / $promoPrice) * 100, 2) : 0.0;

        $minMarginRatio = $minMarginPercent / 100;
        $minSafePrice = $minMarginRatio < 1 ? round($totalHpp / (1 - $minMarginRatio), 2) : 0.0;
        $maxSafeDiscountPercent = $normalPrice > 0 && $minSafePrice > 0
            ? round(max(0.0, (1 - ($minSafePrice / $normalPrice)) * 100), 2)
            : 0.0;

        return [
            'matched_products' => $matchedProducts,
            'unmatched_names' => $unmatchedNames,
            'normal_price' => round($normalPrice, 2),
            'total_hpp' => round($totalHpp, 2),
            'promo_price' => $promoPrice,
            'discount_amount' => $discountAmount,
            'effective_discount_percent' => $effectiveDiscountPercent,
            'estimated_profit_rp' => $estimatedProfit,
            'estimated_margin_percent' => $estimatedMarginPercent,
            'min_margin_percent' => $minMarginPercent,
            'is_margin_safe' => $estimatedMarginPercent >= $minMarginPercent,
            'min_safe_promo_price' => $minSafePrice,
            'max_safe_discount_percent' => $maxSafeDiscountPercent,
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function generateDecoyPricing(Restaurant $restaurant, array $args): array
    {
        $productNames = array_values(array_filter(array_map(
            fn ($v): string => trim((string) $v),
            (array) ($args['product_names'] ?? [])
        )));

        $decoy = $this->salesStrategy->buildDecoyForMenu($restaurant, $productNames);
        if ($decoy === null) {
            return ['error' => 'Minimal diperlukan 2 produk menu aktif untuk menyusun strategi Decoy Pricing 3 tier.'];
        }

        return [
            'decoy_strategy' => $decoy,
            'can_propose_to_queue' => true,
            'note' => 'Owner dapat menyetujui paket Target Utama AI untuk dimasukkan ke antrean persetujuan promo (maksimal 5 slot pending) melalui propose_bundling_promo.',
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function forecastIngredientPurchase(Restaurant $restaurant, array $args): array
    {
        $growthPercent = max(-90.0, min(500.0, (float) ($args['growth_percent'] ?? 30.0)));
        $days = max(1, min(30, (int) ($args['days'] ?? 2)));
        $lookbackDays = max(1, min(90, (int) ($args['lookback_days'] ?? 30)));

        $now = Carbon::now('Asia/Jakarta');
        $lookbackStart = $now->copy()->subDays($lookbackDays - 1)->startOfDay();

        $sales = Sale::forRestaurant($restaurant)
            ->where('status', SaleStatus::Paid)
            ->where('transaction_date', '>=', $lookbackStart)
            ->with('details.product.recipes.ingredient')
            ->get();

        if ($sales->isEmpty()) {
            return [
                'has_sales_history' => false,
                'growth_percent' => $growthPercent,
                'days' => $days,
                'lookback_days' => $lookbackDays,
                'items' => [],
                'total_estimated_purchase_cost_rp' => 0.0,
                'note' => 'Belum ada transaksi penjualan paid pada periode histori sehingga kebutuhan belanja bahan berbasis penjualan belum dapat diproyeksikan.',
            ];
        }

        $observedSalesDays = max(1, $sales->map(
            fn (Sale $sale): string => $sale->transaction_date->copy()->timezone('Asia/Jakarta')->toDateString()
        )->unique()->count());

        $totalUsageByIngredient = [];
        $ingredientModels = [];

        foreach ($sales as $sale) {
            foreach ($sale->details as $detail) {
                $product = $detail->product;
                if (! $product) {
                    continue;
                }

                $portionsPerBatch = max(1, (int) $product->batch_portions);
                $factor = $detail->quantity / $portionsPerBatch;

                foreach ($product->recipes as $recipe) {
                    $ingredient = $recipe->ingredient;
                    if (! $ingredient) {
                        continue;
                    }

                    $qty = (float) $recipe->quantity * $factor;
                    if ($qty <= 0) {
                        continue;
                    }

                    $ingredientModels[$ingredient->id] = $ingredient;
                    $totalUsageByIngredient[$ingredient->id] = ($totalUsageByIngredient[$ingredient->id] ?? 0.0) + $qty;
                }
            }
        }

        $multiplier = ($days / $observedSalesDays) * (1 + ($growthPercent / 100));
        $items = [];
        $totalCost = 0.0;

        foreach ($totalUsageByIngredient as $ingredientId => $observedQty) {
            $ingredient = $ingredientModels[$ingredientId];
            $dailyAvg = $observedQty / $observedSalesDays;
            $estimatedNeeded = round($observedQty * $multiplier, 2);
            $currentStock = round((float) $ingredient->stock, 2);
            $shortfallQty = round(max(0.0, $estimatedNeeded - $currentStock), 2);
            $unitPrice = (float) $ingredient->current_price;
            $estimatedCost = round($shortfallQty * $unitPrice, 2);
            $totalCost += $estimatedCost;

            $items[] = [
                'ingredient_id' => $ingredient->id,
                'name' => $ingredient->name,
                'unit' => $ingredient->unit,
                'daily_avg_usage' => round($dailyAvg, 2),
                'estimated_needed_qty' => $estimatedNeeded,
                'current_stock' => $currentStock,
                'shortfall_to_buy_qty' => $shortfallQty,
                'current_price_per_unit' => round($unitPrice, 4),
                'estimated_purchase_cost_rp' => $estimatedCost,
                'is_below_minimum' => $ingredient->isLowStock(),
            ];
        }

        usort($items, fn (array $a, array $b): int => [$b['estimated_purchase_cost_rp'], $b['estimated_needed_qty']] <=> [$a['estimated_purchase_cost_rp'], $a['estimated_needed_qty']]);

        return [
            'has_sales_history' => true,
            'growth_percent' => $growthPercent,
            'days' => $days,
            'lookback_days' => $lookbackDays,
            'observed_sales_days' => $observedSalesDays,
            'paid_transactions' => $sales->count(),
            'total_estimated_purchase_cost_rp' => round($totalCost, 2),
            'items' => array_slice($items, 0, 20),
            'assumptions' => [
                'basis' => 'Rata-rata pemakaian bahan per hari aktif transaksi paid di POS dikalikan jumlah hari proyeksi dan persentase kenaikan penjualan, lalu dikurangi stok fisik tercatat saat ini.',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function queryInventoryAndWasteSummary(Restaurant $restaurant, string $period, ?string $ingredientFilter = null): array
    {
        [$start, $end] = $this->resolvePeriodRange($period);
        $alerts = $this->inventoryService->getAlerts($restaurant);
        $filterNeedle = $ingredientFilter !== null ? mb_strtolower(trim($ingredientFilter)) : '';

        $lowStock = array_map(function (array $item): array {
            $item['deficit_qty'] = round(max(0.0, (float) $item['minimum_stock'] - (float) $item['stock']), 2);

            return $item;
        }, $alerts['low_stock']);

        $sales = Sale::forRestaurant($restaurant)
            ->where('status', SaleStatus::Paid)
            ->whereBetween('transaction_date', [$start, $end])
            ->with('details.product.recipes.ingredient')
            ->get();

        $wasteByIngredient = [];
        $totalWasteCost = 0.0;

        foreach ($sales as $sale) {
            foreach ($sale->details as $detail) {
                $product = $detail->product;
                if (! $product) {
                    continue;
                }

                $portionsPerBatch = max(1, (int) $product->batch_portions);
                $factor = $detail->quantity / $portionsPerBatch;

                foreach ($product->recipes as $recipe) {
                    $ingredient = $recipe->ingredient;
                    if (! $ingredient) {
                        continue;
                    }

                    $usedQty = (float) $recipe->quantity * $factor;
                    $wasteRate = max(0.0, min(0.95, (float) $ingredient->waste_rate));
                    if ($usedQty <= 0 || $wasteRate <= 0) {
                        continue;
                    }

                    $wasteQty = $usedQty * $wasteRate;
                    $wasteCost = $wasteQty * (float) $ingredient->current_price;

                    if (! isset($wasteByIngredient[$ingredient->id])) {
                        $wasteByIngredient[$ingredient->id] = [
                            'ingredient_id' => $ingredient->id,
                            'name' => $ingredient->name,
                            'unit' => $ingredient->unit,
                            'waste_rate_percent' => round($wasteRate * 100, 2),
                            'estimated_used_qty' => 0.0,
                            'estimated_waste_qty' => 0.0,
                            'estimated_waste_cost_rp' => 0.0,
                        ];
                    }

                    $wasteByIngredient[$ingredient->id]['estimated_used_qty'] = round($wasteByIngredient[$ingredient->id]['estimated_used_qty'] + $usedQty, 2);
                    $wasteByIngredient[$ingredient->id]['estimated_waste_qty'] = round($wasteByIngredient[$ingredient->id]['estimated_waste_qty'] + $wasteQty, 2);
                    $wasteByIngredient[$ingredient->id]['estimated_waste_cost_rp'] = round($wasteByIngredient[$ingredient->id]['estimated_waste_cost_rp'] + $wasteCost, 2);
                    $totalWasteCost += $wasteCost;
                }
            }
        }

        $wasteRows = array_values($wasteByIngredient);
        usort($wasteRows, fn (array $a, array $b): int => $b['estimated_waste_cost_rp'] <=> $a['estimated_waste_cost_rp']);

        $ingredientsQuery = Ingredient::forRestaurant($restaurant)->orderBy('name');
        if ($filterNeedle !== '') {
            $ingredientsQuery->whereRaw('LOWER(name) like ?', ['%'.$filterNeedle.'%']);
        }
        $ingredients = $ingredientsQuery->get();

        $latestPurchases = PurchaseDetail::query()
            ->select('purchase_details.*', 'cash_transactions.transaction_date', 'cash_transactions.description')
            ->join('cash_transactions', 'cash_transactions.id', '=', 'purchase_details.cash_transaction_id')
            ->where('cash_transactions.restaurant_id', $restaurant->id)
            ->whereIn('purchase_details.ingredient_id', $ingredients->pluck('id'))
            ->orderByDesc('cash_transactions.transaction_date')
            ->get()
            ->groupBy('ingredient_id');

        $benchmarks = $ingredients->map(function (Ingredient $ing) use ($latestPurchases): array {
            $latest = $latestPurchases->get($ing->id)?->first();

            return [
                'ingredient_id' => $ing->id,
                'name' => $ing->name,
                'unit' => $ing->unit,
                'current_stock' => round((float) $ing->stock, 2),
                'minimum_stock' => round((float) $ing->minimum_stock, 2),
                'current_price_per_unit' => round((float) $ing->current_price, 4),
                'waste_rate_percent' => round((float) $ing->waste_rate * 100, 2),
                'last_purchase_unit_price' => $latest ? round((float) $latest->unit_price, 4) : null,
                'last_purchase_date' => $latest?->transaction_date ? Carbon::parse($latest->transaction_date, 'Asia/Jakarta')->toDateString() : null,
            ];
        })->values()->all();

        return [
            'period' => $period,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'low_stock_count' => count($lowStock),
            'low_stock' => $lowStock,
            'theoretical_waste_estimate' => [
                'is_theoretical_only' => true,
                'total_estimated_waste_cost_rp' => round($totalWasteCost, 2),
                'by_ingredient' => array_slice($wasteRows, 0, 10),
                'limitation_note' => 'Nilai ini adalah estimasi teoritis berdasarkan waste_rate bahan baku dikalikan pemakaian resep dari transaksi POS periode ini, bukan catatan waste log fisik harian (bahan busuk/terbuang) karena modul waste log belum tersedia.',
            ],
            'ingredient_price_benchmarks' => array_slice($benchmarks, 0, 15),
            'supplier_directory_status' => [
                'has_supplier_directory' => false,
                'note' => 'Database toko belum menyimpan tabel daftar/kontak supplier maupun harga pasar supplier eksternal secara real-time; gunakan patokan harga beli terakhir di atas sebagai pembanding saat survei supplier lokal.',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function researchMarketAndTrends(Restaurant $restaurant, array $args): array
    {
        $rawQuery = trim((string) ($args['query'] ?? ''));
        if ($rawQuery === '') {
            return ['error' => 'Topik riset pasar tidak boleh kosong.'];
        }

        $includeLocation = (bool) ($args['include_store_location'] ?? true);
        $storeAddress = trim((string) ($restaurant->address ?? ''));
        $locationConfigured = $storeAddress !== '';

        $effectiveQuery = $includeLocation && $locationConfigured
            ? "{$rawQuery} (lokasi referensi: {$storeAddress})"
            : $rawQuery;

        $resp = $this->gemini->generateGroundedSearch($effectiveQuery);

        if (! $resp['ok']) {
            return [
                'error' => $resp['error'] ?? 'Pencarian riset pasar gagal dijalankan.',
                'location_configured' => $locationConfigured,
                'store_address' => $locationConfigured ? $storeAddress : null,
            ];
        }

        return [
            'query' => $rawQuery,
            'location_configured' => $locationConfigured,
            'store_address' => $locationConfigured ? $storeAddress : null,
            'summary' => $resp['text'],
            'sources' => $resp['sources'],
            'sources_count' => count($resp['sources']),
            'model' => $resp['model'],
            'latency_ms' => $resp['latency_ms'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function calculateUmkmTaxEstimate(Restaurant $restaurant, string $period): array
    {
        [$start, $end] = $this->resolvePeriodRange($period);
        $now = Carbon::now('Asia/Jakarta');
        $yearStart = $now->copy()->startOfYear();

        $periodRevenue = (float) Sale::forRestaurant($restaurant)
            ->where('status', SaleStatus::Paid)
            ->whereBetween('transaction_date', [$start, $end])
            ->sum('grand_total');

        $ytdRevenue = (float) Sale::forRestaurant($restaurant)
            ->where('status', SaleStatus::Paid)
            ->whereBetween('transaction_date', [$yearStart, $now->copy()->endOfDay()])
            ->sum('grand_total');

        $taxableYtdForWpOp = max(0.0, $ytdRevenue - 500000000.0);

        return [
            'period' => $period,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'period_revenue_net' => round($periodRevenue, 2),
            'pph_final_05_percent_period_raw' => round($periodRevenue * 0.005, 2),
            'ytd_revenue_net' => round($ytdRevenue, 2),
            'wp_op_exempt_threshold_annual' => 500000000.0,
            'wp_op_taxable_ytd_above_500m' => round($taxableYtdForWpOp, 2),
            'wp_op_estimated_pph_ytd' => round($taxableYtdForWpOp * 0.005, 2),
            'is_tax_advice' => false,
            'notes' => [
                'Simulasi memakai tarif PPh Final UMKM 0,5% dari omzet bersih POS (grand_total).',
                'Untuk Wajib Pajak Orang Pribadi (WP OP), omzet kumulatif sampai Rp 500 juta/tahun tidak dikenai PPh Final; tarif 0,5% berlaku atas bagian omzet di atas Rp 500 juta (tergantung bentuk usaha dan ketentuan pajak berlaku).',
                'Ini adalah simulasi edukatif, bukan nasihat pajak resmi; konsultasikan pelaporan SPT dengan konsultan pajak atau KPP setempat.',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function evaluateBranchExpansion(Restaurant $restaurant, array $args): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $currentCash = $this->queryCashflowAndTarget($restaurant, 'month');
        $monthlyHistory = [];
        $totalNetOperating = 0.0;
        $totalOutflow = 0.0;
        $positiveMonths = 0;

        for ($i = 2; $i >= 0; $i--) {
            $mStart = $now->copy()->subMonthsNoOverflow($i)->startOfMonth();
            $mEnd = $now->copy()->subMonthsNoOverflow($i)->endOfMonth();
            $txs = CashTransaction::forRestaurant($restaurant)
                ->where('status', CashTransactionStatus::Posted)
                ->whereBetween('transaction_date', [$mStart, $mEnd])
                ->get();
            $summary = CashflowService::summarize($txs, 0.0);
            $netOp = (float) ($summary['net_operating_cashflow'] ?? 0.0);
            $opOutflow = (float) ($summary['operating_outflows'] ?? 0.0);
            $totalNetOperating += $netOp;
            $totalOutflow += $opOutflow;
            if ($netOp > 0) {
                $positiveMonths++;
            }

            $monthlyHistory[] = [
                'month' => $mStart->format('Y-m'),
                'sales_cash_in' => round((float) ($summary['sales'] ?? 0.0), 2),
                'operating_outflows' => round($opOutflow, 2),
                'net_operating_cashflow' => round($netOp, 2),
            ];
        }

        $avgMonthlyOutflow = round($totalOutflow / 3, 2);
        $recommendedEmergencyBuffer = round($avgMonthlyOutflow * 3, 2);
        $endingCash = round((float) ($currentCash['cash_summary']['ending_cash_balance'] ?? 0.0), 2);
        $cashAfterBuffer = round(max(0.0, $endingCash - $recommendedEmergencyBuffer), 2);

        $estimatedCapex = isset($args['estimated_capex']) ? max(0.0, (float) $args['estimated_capex']) : null;
        $estimatedFixedCost = isset($args['estimated_monthly_fixed_cost']) ? max(0.0, (float) $args['estimated_monthly_fixed_cost']) : null;

        $metrics = $this->salesProfitMetrics($restaurant, $now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay());
        $avgMarginRatio = $metrics['revenue'] > 0
            ? max(0.0, $metrics['gross_profit'] / $metrics['revenue'])
            : 0.0;

        $bepRevenue = $estimatedFixedCost !== null && $avgMarginRatio > 0
            ? round($estimatedFixedCost / $avgMarginRatio, 2)
            : null;
        $avgMonthlyNetOp = round($totalNetOperating / 3, 2);
        $paybackMonths = $estimatedCapex !== null && $avgMonthlyNetOp > 0
            ? round($estimatedCapex / $avgMonthlyNetOp, 1)
            : null;

        return [
            'ending_cash_balance' => $endingCash,
            'avg_monthly_operating_outflow_3m' => $avgMonthlyOutflow,
            'recommended_emergency_buffer_3m' => $recommendedEmergencyBuffer,
            'available_cash_above_buffer' => $cashAfterBuffer,
            'avg_monthly_net_operating_cashflow_3m' => $avgMonthlyNetOp,
            'positive_cashflow_months_of_3' => $positiveMonths,
            'monthly_history_3m' => $monthlyHistory,
            'new_branch_simulation' => [
                'estimated_capex' => $estimatedCapex,
                'estimated_monthly_fixed_cost' => $estimatedFixedCost,
                'assumed_gross_margin_percent' => round($avgMarginRatio * 100, 2),
                'estimated_monthly_bep_revenue' => $bepRevenue,
                'estimated_payback_months_at_current_profit_pace' => $paybackMonths,
                'needs_capex_and_fixed_cost_input' => $estimatedCapex === null || $estimatedFixedCost === null,
            ],
            'readiness_summary' => $positiveMonths >= 2 && $endingCash > $recommendedEmergencyBuffer
                ? 'Arus kas operasional cenderung positif dan saldo kas melebihi cadangan darurat 3 bulan.'
                : 'Disarankan memperkuat arus kas positif konsisten dan cadangan kas darurat 3 bulan sebelum ekspansi cabang.',
        ];
    }
}
