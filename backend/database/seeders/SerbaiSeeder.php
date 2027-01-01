<?php

namespace Database\Seeders;

use App\Enums\AgentExecutionStatus;
use App\Enums\AiRecommendationType;
use App\Enums\CashCategory;
use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Enums\ChatSender;
use App\Enums\PaymentGatewayEnvironment;
use App\Enums\PaymentGatewayProvider;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PromotionItemRole;
use App\Enums\PromotionSource;
use App\Enums\PromotionStatus;
use App\Enums\PromotionType;
use App\Enums\QrisMode;
use App\Enums\RecommendationStatus;
use App\Enums\SaleStatus;
use App\Models\AgentExecutionLog;
use App\Models\AiRecommendation;
use App\Models\CashTransaction;
use App\Models\Category;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Ingredient;
use App\Models\IngredientPriceHistory;
use App\Models\Product;
use App\Models\ProfitTarget;
use App\Models\Promotion;
use App\Models\PromotionDetail;
use App\Models\PurchaseDetail;
use App\Models\Recipe;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class SerbaiSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::create([
            'name' => 'Beni',
            'email' => 'beni@gmail.com',
            'password' => 'password123',
            'email_verified_at' => now(),
        ]);

        $restaurant = Restaurant::create([
            'owner_id' => $owner->id,
            'name' => 'Ayam Geprek Mas Beni',
            'address' => 'Jl. Merdeka No. 45, Bandung',
            'phone' => '0812-3456-7890',
            'opening_cash_balance' => 35000000,
            'qris_mode' => QrisMode::Gateway,
            'payment_gateway_provider' => PaymentGatewayProvider::Midtrans,
            'payment_gateway_environment' => PaymentGatewayEnvironment::Sandbox,
        ]);

        $catGeprek = Category::create(['restaurant_id' => $restaurant->id, 'name' => 'Ayam Geprek']);
        $catMinuman = Category::create(['restaurant_id' => $restaurant->id, 'name' => 'Minuman']);
        $catLauk = Category::create(['restaurant_id' => $restaurant->id, 'name' => 'Lauk & Tambahan']);

        $ingredientsData = [
            'ayam' => ['Ayam Potong Segar', null, 'gram', 4000, 5000, 35.0, 0.15, 8.5, [35.0, 35.0, 35.0]],
            'cabai' => ['Cabai Rawit Merah', null, 'gram', 1500, 2000, 62.0, 0.05, 8.5, [48.0, 54.0, 62.0]],
            'minyak' => ['Minyak Goreng', 'Kemasan Premium', 'ml', 2000, 5000, 29.0, 0.05, 8.0, [22.0, 24.5, 29.0]],
            'beras' => ['Beras Medium', 'Pandan Wangi', 'gram', 18000, 5000, 14.0, 0.03, 7.5, [13.5, 14.0, 14.0]],
            'tepung' => ['Tepung Bumbu Crispy', 'Sasa Serbaguna', 'gram', 8000, 3000, 16.0, 0.02, 8.0, [16.0, 16.0, 16.0]],
            'keju' => ['Keju Mozzarella', 'Mozzarella Blok Impor', 'gram', 1800, 1000, 95.0, 0.02, 9.0, [86.0, 89.0, 95.0]],
            'teh' => ['Daun Teh & Gula', 'Teh Sariwangi', 'gram', 4500, 1500, 18.0, 0.01, 7.5, [18.0, 18.0, 18.0]],
            'jeruk' => ['Jeruk Peras Segar', null, 'gram', 3200, 1500, 24.0, 0.20, 8.0, [22.0, 23.0, 24.0]],
            'tahu_tempe' => ['Tahu & Tempe Segar', null, 'pcs', 65, 25, 1800.0, 0.02, 8.0, [1700.0, 1800.0, 1800.0]],
            'sayur' => ['Kol & Sayur Sup', null, 'gram', 4000, 1500, 15.0, 0.10, 7.5, [14.0, 15.0, 15.0]],
        ];

        $ingredients = [];
        foreach ($ingredientsData as $key => [$name, $brand, $unit, $stock, $minStock, $price, $waste, $quality, $history]) {
            $ing = Ingredient::create([
                'restaurant_id' => $restaurant->id,
                'name' => $name,
                'brand' => $brand,
                'unit' => $unit,
                'stock' => $stock,
                'minimum_stock' => $minStock,
                'current_price' => $price,
                'waste_rate' => $waste,
                'quality_score' => $quality,
            ]);
            $ingredients[$key] = $ing;

            $monthsAgo = [60, 30, 5];
            $prevPrice = null;
            foreach ($history as $idx => $histPrice) {
                IngredientPriceHistory::create([
                    'ingredient_id' => $ing->id,
                    'old_price' => $prevPrice,
                    'price' => $histPrice,
                    'recorded_at' => now()->subDays($monthsAgo[$idx]),
                ]);
                $prevPrice = $histPrice;
            }
        }

        $productsData = [
            'geprek_ori' => [
                $catGeprek->id,
                'Ayam Geprek Original',
                'Ayam goreng crispy digeprek dengan sambal bawang pedas gurih dan nasi hangat.',
                18000,
                1000,
                0.35,
                [
                    'ayam' => 130,
                    'beras' => 110,
                    'cabai' => 25,
                    'minyak' => 35,
                    'tepung' => 35,
                ],
            ],
            'geprek_matah' => [
                $catGeprek->id,
                'Ayam Geprek Sambal Matah',
                'Ayam geprek renyah dengan siraman sambal matah segar khas Bali.',
                21000,
                1000,
                0.35,
                [
                    'ayam' => 130,
                    'beras' => 110,
                    'cabai' => 30,
                    'minyak' => 40,
                    'tepung' => 35,
                ],
            ],
            'geprek_mozza' => [
                $catGeprek->id,
                'Ayam Geprek Keju Mozza',
                'Ayam geprek pedas dengan lelehan keju mozzarella panggang.',
                24000,
                1200,
                0.35,
                [
                    'ayam' => 130,
                    'beras' => 110,
                    'cabai' => 20,
                    'minyak' => 35,
                    'tepung' => 35,
                    'keju' => 45,
                ],
            ],
            'es_teh' => [
                $catMinuman->id,
                'Es Teh Manis',
                'Teh seduh wangi dengan gula asli dan es batu kristal.',
                5000,
                400,
                0.60,
                [
                    'teh' => 30,
                ],
            ],
            'es_jeruk' => [
                $catMinuman->id,
                'Es Jeruk Segar',
                'Perasan jeruk segar dingin penyeimbang rasa pedas.',
                7000,
                400,
                0.45,
                [
                    'jeruk' => 100,
                ],
            ],
            'tahu_tempe' => [
                $catLauk->id,
                'Tahu Tempe Geprek',
                'Tahu dan tempe goreng renyah penyet sambal bawang.',
                12000,
                600,
                0.40,
                [
                    'tahu_tempe' => 2,
                    'cabai' => 20,
                    'minyak' => 30,
                ],
            ],
            'kol_goreng' => [
                $catLauk->id,
                'Kol Goreng Crispy',
                'Irisan kol segar digoreng garing gurih.',
                8000,
                500,
                0.45,
                [
                    'sayur' => 90,
                    'minyak' => 35,
                ],
            ],
            'sup_ayam' => [
                $catLauk->id,
                'Sup Ayam Hangat',
                'Kuah kaldu ayam gurih dengan potongan ayam dan sayuran segar.',
                16000,
                1000,
                0.30,
                [
                    'ayam' => 120,
                    'sayur' => 120,
                ],
            ],
            'nasi_putih' => [
                $catLauk->id,
                'Nasi Putih Tambahan',
                'Porsi tambahan nasi putih pulen hangat.',
                5000,
                300,
                0.50,
                [
                    'beras' => 120,
                ],
            ],
        ];

        $products = [];
        $productHpp = [];
        foreach ($productsData as $key => [$catId, $name, $desc, $price, $packaging, $targetMargin, $recipeMap]) {
            $product = Product::create([
                'restaurant_id' => $restaurant->id,
                'category_id' => $catId,
                'name' => $name,
                'description' => $desc,
                'selling_price' => $price,
                'packaging_cost' => $packaging,
                'batch_portions' => 1,
                'labor_cost' => 0,
                'overhead_cost' => 0,
                'fixed_cost_monthly' => 1750000,
                'target_margin' => $targetMargin,
                'is_active' => true,
            ]);
            $products[$key] = $product;

            $hpp = (float) $packaging;
            foreach ($recipeMap as $ingKey => $qty) {
                $ing = $ingredients[$ingKey];
                Recipe::create([
                    'product_id' => $product->id,
                    'ingredient_id' => $ing->id,
                    'quantity' => $qty,
                ]);
                $effPrice = (float) $ing->current_price / (1 - (float) $ing->waste_rate);
                $hpp += $qty * $effPrice;
            }
            $productHpp[$key] = round($hpp, 2);
        }

        $profitTarget = ProfitTarget::create([
            'restaurant_id' => $restaurant->id,
            'target_amount' => 150000000,
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfMonth()->toDateString(),
        ]);

        // Seed 30 hari transaksi penjualan (membentuk Best Seller & Worst Seller realistis)
        $orderTemplates = [
            [['geprek_ori', 2], ['es_teh', 2], ['tahu_tempe', 1]],
            [['geprek_ori', 1], ['es_teh', 1]],
            [['geprek_matah', 2], ['es_teh', 2], ['kol_goreng', 1]],
            [['geprek_mozza', 1], ['es_teh', 1]],
            [['geprek_ori', 2], ['geprek_matah', 1], ['es_teh', 3]],
            [['geprek_ori', 1], ['es_jeruk', 1]],
            [['geprek_mozza', 2], ['kol_goreng', 1], ['es_teh', 2]],
            [['geprek_matah', 1], ['sup_ayam', 1], ['nasi_putih', 1]],
        ];

        $methods = [PaymentMethod::Cash, PaymentMethod::Qris];
        $seq = 1;
        for ($dayOffset = 25; $dayOffset >= 0; $dayOffset--) {
            $txDate = Carbon::now('Asia/Jakarta')->subDays($dayOffset)->setTime(11 + ($dayOffset % 8), ($dayOffset * 17) % 60);
            $template = $orderTemplates[$dayOffset % count($orderTemplates)];

            $total = 0.0;
            $lines = [];
            foreach ($template as [$pKey, $qty]) {
                $prod = $products[$pKey];
                $sub = (float) $prod->selling_price * $qty;
                $total += $sub;
                $lines[] = [
                    'product_id' => $prod->id,
                    'quantity' => $qty,
                    'unit_price' => (float) $prod->selling_price,
                    'unit_cost' => $productHpp[$pKey],
                    'subtotal' => $sub,
                ];
            }

            $discount = ($dayOffset % 5 === 0) ? 3000.0 : 0.0;
            $grandTotal = max(0, $total - $discount);
            $method = $methods[$dayOffset % count($methods)];
            $paid = $method === PaymentMethod::Cash ? ceil($grandTotal / 50000) * 50000 : $grandTotal;
            $isVoid = ($dayOffset === 3);
            $isQris = $method === PaymentMethod::Qris;

            $invoice = 'INV-'.$txDate->format('Ymd').'-'.str_pad((string) $seq++, 4, '0', STR_PAD_LEFT);
            $sale = Sale::create([
                'restaurant_id' => $restaurant->id,
                'cashier_id' => $owner->id,
                'invoice_number' => $invoice,
                'total' => $total,
                'discount' => $discount,
                'grand_total' => $grandTotal,
                'payment_method' => $method,
                'payment_provider' => $isQris ? 'midtrans' : 'cash',
                'payment_reference' => $isQris ? $invoice : null,
                'paid_amount' => $paid,
                'change_amount' => max(0, $paid - $grandTotal),
                'status' => $isVoid ? SaleStatus::Void : SaleStatus::Paid,
                'payment_status' => PaymentStatus::Settled,
                'paid_at' => $txDate,
                'stock_deducted_at' => $txDate,
                'estimated_mdr_fee' => $isQris ? round($grandTotal * 0.007, 2) : 0,
                'payment_metadata' => $isQris ? [
                    'environment' => PaymentGatewayEnvironment::Sandbox->value,
                    'credential_source' => 'local_simulator',
                    'is_simulated' => true,
                    'settled_via' => 'seeded_demo',
                ] : null,
                'note' => $isVoid ? 'Pembatalan pesanan oleh pelanggan' : null,
                'transaction_date' => $txDate,
            ]);

            foreach ($lines as $line) {
                SaleDetail::create(array_merge($line, ['sale_id' => $sale->id]));
            }

            CashTransaction::create([
                'restaurant_id' => $restaurant->id,
                'user_id' => $owner->id,
                'sale_id' => $sale->id,
                'type' => CashTransactionType::In,
                'category' => CashCategory::Penjualan,
                'description' => "Pembayaran Kasir — {$invoice}",
                'amount' => $grandTotal,
                'status' => $isVoid ? CashTransactionStatus::Void : CashTransactionStatus::Posted,
                'transaction_date' => $txDate,
            ]);
        }

        // Seed transaksi kas manual (Belanja bahan + operasional + katering + prive)
        $belanjaTx = CashTransaction::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'sale_id' => null,
            'type' => CashTransactionType::Out,
            'category' => CashCategory::BelanjaBahan,
            'description' => 'Pembelian Ayam Potong 15 kg, Cabai Rawit 4 kg & Minyak Goreng 10 L',
            'amount' => 1063000,
            'status' => CashTransactionStatus::Posted,
            'transaction_date' => now()->subDays(2)->setTime(8, 30),
        ]);

        PurchaseDetail::create([
            'cash_transaction_id' => $belanjaTx->id,
            'ingredient_id' => $ingredients['ayam']->id,
            'quantity' => 15000,
            'unit_price' => 35.0,
        ]);
        PurchaseDetail::create([
            'cash_transaction_id' => $belanjaTx->id,
            'ingredient_id' => $ingredients['cabai']->id,
            'quantity' => 4000,
            'unit_price' => 62.0,
        ]);
        PurchaseDetail::create([
            'cash_transaction_id' => $belanjaTx->id,
            'ingredient_id' => $ingredients['minyak']->id,
            'quantity' => 10000,
            'unit_price' => 29.0,
        ]);

        CashTransaction::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'sale_id' => null,
            'type' => CashTransactionType::Out,
            'category' => CashCategory::Operasional,
            'description' => 'Isi ulang Gas LPG 12 kg (2 tabung) & listrik warung',
            'amount' => 420000,
            'status' => CashTransactionStatus::Posted,
            'transaction_date' => now()->subDays(4)->setTime(18, 15),
        ]);

        CashTransaction::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'sale_id' => null,
            'type' => CashTransactionType::Out,
            'category' => CashCategory::Gaji,
            'description' => 'Gaji dua karyawan dapur dan kasir bulan berjalan',
            'amount' => 2400000,
            'status' => CashTransactionStatus::Posted,
            'transaction_date' => now()->subDays(1)->setTime(16, 0),
        ]);

        CashTransaction::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'sale_id' => null,
            'type' => CashTransactionType::In,
            'category' => CashCategory::Penjualan,
            'description' => 'DP Pesanan Katering 30 Box Ayam Geprek Acara Kampus',
            'amount' => 500000,
            'status' => CashTransactionStatus::Posted,
            'transaction_date' => now()->subDays(3)->setTime(15, 20),
        ]);

        CashTransaction::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'sale_id' => null,
            'type' => CashTransactionType::Out,
            'category' => CashCategory::Prive,
            'description' => 'Pengambilan pribadi pemilik (bukan biaya operasional)',
            'amount' => 300000,
            'status' => CashTransactionStatus::Posted,
            'transaction_date' => now()->subDays(6)->setTime(19, 0),
        ]);

        // Seed 4 Rekomendasi Bundling AI Pending (4/5 slot) + Jejak Eksekusi Agen
        $pendingBundles = [
            [
                'title' => 'Paket Hemat Sore: Ayam Geprek Original + Es Jeruk Segar',
                'explanation' => 'Ayam Geprek Original adalah menu terlaris, sedangkan Es Jeruk Segar termasuk menu paling jarang terjual. Bundling Rp 22.000 (diskon Rp 3.000) menjaga margin aman 40%+.',
                'data' => [
                    'strategy_tag' => 'Best + Worst Seller',
                    'normal_price' => 25000,
                    'promo_price' => 22000,
                    'estimated_margin' => 0.42,
                    'items' => [
                        ['product_id' => $products['geprek_ori']->id, 'name' => 'Ayam Geprek Original', 'quantity' => 1, 'item_role' => 'item'],
                        ['product_id' => $products['es_jeruk']->id, 'name' => 'Es Jeruk Segar', 'quantity' => 1, 'item_role' => 'item'],
                    ],
                ],
            ],
            [
                'title' => 'Paket Geprek Komplit Juara (Geprek Mozza + Kol Goreng + Es Teh)',
                'explanation' => 'Mendorong pelanggan naik kelas dari pesanan satuan Rp 18.000 ke paket komplit Rp 31.000 untuk meningkatkan rata-rata nilai transaksi (+24% AOV).',
                'data' => [
                    'strategy_tag' => 'Strategi Decoy Bundle',
                    'normal_price' => 37000,
                    'promo_price' => 31000,
                    'estimated_margin' => 0.44,
                    'items' => [
                        ['product_id' => $products['geprek_mozza']->id, 'name' => 'Ayam Geprek Keju Mozza', 'quantity' => 1, 'item_role' => 'target'],
                        ['product_id' => $products['kol_goreng']->id, 'name' => 'Kol Goreng Crispy', 'quantity' => 1, 'item_role' => 'item'],
                        ['product_id' => $products['es_teh']->id, 'name' => 'Es Teh Manis', 'quantity' => 1, 'item_role' => 'item'],
                    ],
                ],
            ],
            [
                'title' => 'Paket Nongkrong Pedas: Tahu Tempe Geprek + 2 Es Teh Manis',
                'explanation' => 'Penjualan Tahu Tempe Geprek stagnan di jam 15.00–17.00. Dipasangkan dengan Es Teh bermargin tinggi agar perputaran camilan meningkat.',
                'data' => [
                    'strategy_tag' => 'Boost Camilan',
                    'normal_price' => 22000,
                    'promo_price' => 18000,
                    'estimated_margin' => 0.50,
                    'items' => [
                        ['product_id' => $products['tahu_tempe']->id, 'name' => 'Tahu Tempe Geprek', 'quantity' => 1, 'item_role' => 'item'],
                        ['product_id' => $products['es_teh']->id, 'name' => 'Es Teh Manis', 'quantity' => 2, 'item_role' => 'item'],
                    ],
                ],
            ],
            [
                'title' => 'Combo Hangat & Pedas: Geprek Sambal Matah + Sup Ayam Hangat',
                'explanation' => 'Sup Ayam Hangat masuk 3 menu terendah bulan ini. Potongan bundling Rp 4.000 mempercepat perputaran stok kaldu harian.',
                'data' => [
                    'strategy_tag' => 'Laris Makan Siang',
                    'normal_price' => 37000,
                    'promo_price' => 33000,
                    'estimated_margin' => 0.38,
                    'items' => [
                        ['product_id' => $products['geprek_matah']->id, 'name' => 'Ayam Geprek Sambal Matah', 'quantity' => 1, 'item_role' => 'item'],
                        ['product_id' => $products['sup_ayam']->id, 'name' => 'Sup Ayam Hangat', 'quantity' => 1, 'item_role' => 'item'],
                    ],
                ],
            ],
        ];

        foreach ($pendingBundles as $idx => $bundle) {
            $rec = AiRecommendation::create([
                'restaurant_id' => $restaurant->id,
                'user_id' => $owner->id,
                'profit_target_id' => $profitTarget->id,
                'type' => AiRecommendationType::Bundling,
                'status' => RecommendationStatus::Pending,
                'title' => $bundle['title'],
                'explanation' => $bundle['explanation'],
                'recommendation_data' => $bundle['data'],
            ]);

            if ($idx === 0) {
                $steps = [
                    [1, 'query_sales_performance', ['period' => '30_days'], ['best_seller' => 'Ayam Geprek Original', 'worst_seller' => 'Es Jeruk Segar'], 42],
                    [2, 'analyze_bundle_pairs', ['min_margin' => 0.30, 'desired_discount' => 0.12], ['max_discount' => 0.28, 'safe_bundle_price' => 22000], 35],
                    [3, 'propose_bundling_promo', ['pending_slot_check' => '1/5'], ['status' => 'pending_owner_approval'], 18],
                ];
                foreach ($steps as [$order, $tool, $in, $out, $ms]) {
                    AgentExecutionLog::create([
                        'restaurant_id' => $restaurant->id,
                        'user_id' => $owner->id,
                        'recommendation_id' => $rec->id,
                        'workflow_type' => 'bundling',
                        'step_order' => $order,
                        'tool_name' => $tool,
                        'input_payload' => $in,
                        'output_summary' => $out,
                        'status' => AgentExecutionStatus::Success,
                        'latency_ms' => $ms,
                    ]);
                }
            }
        }

        // Seed 1 Rekomendasi Alternatif Bahan Baku (dengan Simulasi Skor 0-100)
        $altRec = AiRecommendation::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'type' => AiRecommendationType::Ingredient,
            'status' => RecommendationStatus::Pending,
            'title' => 'Alternatif Cabai Rawit Merah (+22%) — Kombinasi Cabai Keriting',
            'explanation' => 'Harga Cabai Rawit Merah naik 22% menjadi Rp 62.000/kg. Kombinasi 65% Cabai Rawit + 35% Cabai Merah Keriting menurunkan HPP tanpa menurunkan kepedasan secara signifikan.',
            'recommendation_data' => [
                'ingredient_id' => $ingredients['cabai']->id,
                'ingredient_name' => 'Cabai Rawit Merah',
                'current_price_per_unit' => 62.0,
                'alternative_name' => 'Blend 65% Cabai Rawit + 35% Cabai Keriting',
                'estimated_price_per_unit' => 46.5,
                'unit' => 'gram',
                'estimated_savings_per_portion' => 410,
                'simulation_score' => 84.6,
                'quality_score' => 8.2,
                'affected_product_ids' => [$products['geprek_ori']->id, $products['geprek_matah']->id],
            ],
        ]);

        AgentExecutionLog::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'recommendation_id' => $altRec->id,
            'workflow_type' => 'ingredient',
            'step_order' => 1,
            'tool_name' => 'detect_ingredient_anomalies',
            'input_payload' => ['spike_threshold' => 0.15],
            'output_summary' => ['flagged' => ['Cabai Rawit Merah (+22%)', 'Minyak Goreng (+18%)']],
            'status' => AgentExecutionStatus::Success,
            'latency_ms' => 28,
        ]);

        AgentExecutionLog::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'recommendation_id' => $altRec->id,
            'workflow_type' => 'ingredient',
            'step_order' => 2,
            'tool_name' => 'run_ingredient_simulation',
            'input_payload' => ['w_cost' => 0.5, 'w_quality' => 0.5],
            'output_summary' => ['best_label' => 'Rekomendasi Terbaik', 'final_score' => 84.6],
            'status' => AgentExecutionStatus::Success,
            'latency_ms' => 31,
        ]);

        // Seed 1 Rekomendasi Penyesuaian Harga Saran Menu
        AiRecommendation::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'type' => AiRecommendationType::PriceAdjustment,
            'status' => RecommendationStatus::Pending,
            'title' => 'Penyesuaian Harga Saran: Ayam Geprek Keju Mozza',
            'explanation' => 'Kenaikan harga Keju Mozzarella (+6,7%) dan Minyak Goreng (+18%) menekan margin Ayam Geprek Keju Mozza. Harga saran pembulatan Rp 500 ke Rp 26.000 memulihkan target margin 35%.',
            'cost_snapshot' => $productHpp['geprek_mozza'],
            'recommendation_data' => [
                'product_id' => $products['geprek_mozza']->id,
                'product_name' => 'Ayam Geprek Keju Mozza',
                'current_price' => 24000,
                'suggested_price' => 26000,
                'hpp' => $productHpp['geprek_mozza'],
            ],
        ]);

        // Seed 3 Promo Resmi (2 Aktif + 1 Terjadwal)
        $promoAi = Promotion::create([
            'restaurant_id' => $restaurant->id,
            'approved_by' => $owner->id,
            'name' => 'Paket Hemat Siang — Geprek Original & Es Teh',
            'description' => 'Bundling menu favorit makan siang untuk meningkatkan rata-rata transaksi.',
            'type' => PromotionType::Bundling,
            'source' => PromotionSource::Ai,
            'promo_price' => 20000,
            'status' => PromotionStatus::Approved,
            'start_date' => now()->subDays(10),
            'end_date' => now()->addDays(20),
        ]);
        PromotionDetail::create(['promotion_id' => $promoAi->id, 'product_id' => $products['geprek_ori']->id, 'quantity' => 1, 'item_role' => PromotionItemRole::Item]);
        PromotionDetail::create(['promotion_id' => $promoAi->id, 'product_id' => $products['es_teh']->id, 'quantity' => 1, 'item_role' => PromotionItemRole::Item]);

        $promoManual = Promotion::create([
            'restaurant_id' => $restaurant->id,
            'approved_by' => $owner->id,
            'name' => 'Promo Akhir Pekan Ramean',
            'description' => 'Paket hemat makan berdua hasil acuan data Best Seller AI Chatbot.',
            'type' => PromotionType::Bundling,
            'source' => PromotionSource::Manual,
            'promo_price' => 56000,
            'status' => PromotionStatus::Approved,
            'start_date' => now()->subDays(5),
            'end_date' => now()->addDays(15),
        ]);
        PromotionDetail::create(['promotion_id' => $promoManual->id, 'product_id' => $products['geprek_matah']->id, 'quantity' => 2, 'item_role' => PromotionItemRole::Item]);
        PromotionDetail::create(['promotion_id' => $promoManual->id, 'product_id' => $products['tahu_tempe']->id, 'quantity' => 1, 'item_role' => PromotionItemRole::Item]);
        PromotionDetail::create(['promotion_id' => $promoManual->id, 'product_id' => $products['es_teh']->id, 'quantity' => 2, 'item_role' => PromotionItemRole::Item]);

        $promoDecoy = Promotion::create([
            'restaurant_id' => $restaurant->id,
            'approved_by' => $owner->id,
            'name' => 'Paket Geprek Komplit Juara (Decoy Target)',
            'description' => 'Paket bundling target utama strategi Decoy Product.',
            'type' => PromotionType::Decoy,
            'source' => PromotionSource::Ai,
            'promo_price' => 27000,
            'status' => PromotionStatus::Approved,
            'start_date' => now()->addDays(3),
            'end_date' => now()->addDays(25),
        ]);
        PromotionDetail::create(['promotion_id' => $promoDecoy->id, 'product_id' => $products['geprek_ori']->id, 'quantity' => 1, 'item_role' => PromotionItemRole::Target]);
        PromotionDetail::create(['promotion_id' => $promoDecoy->id, 'product_id' => $products['es_teh']->id, 'quantity' => 1, 'item_role' => PromotionItemRole::Item]);
        PromotionDetail::create(['promotion_id' => $promoDecoy->id, 'product_id' => $products['kol_goreng']->id, 'quantity' => 1, 'item_role' => PromotionItemRole::Item]);

        // Seed 2 Sesi AI Chatbot dengan Rich Widget Metadata
        $session1 = ChatSession::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'title' => 'Best Seller & Worst Seller Bulan Ini',
        ]);

        ChatMessage::create([
            'session_id' => $session1->id,
            'sender' => ChatSender::User,
            'message' => 'Tampilkan produk best seller dan worst seller bulan ini dong, lalu kasih saran bundling yang bagus buat naikin penjualan menu yang sepi.',
        ]);

        ChatMessage::create([
            'session_id' => $session1->id,
            'sender' => ChatSender::Ai,
            'message' => 'Berikut rangkuman performa menu Ayam Geprek Mas Beni berdasarkan transaksi kasir bulan ini. Saran saya, pasangkan Best Seller (Ayam Geprek Original) dengan Worst Seller (Es Jeruk Segar) dalam paket bundling Rp 22.000 (hemat Rp 3.000).',
            'metadata' => [
                'widget_type' => 'sales_ranking',
                'best_sellers' => [
                    ['name' => 'Es Teh Manis', 'qty' => 38, 'revenue' => 190000],
                    ['name' => 'Ayam Geprek Original', 'qty' => 24, 'revenue' => 432000],
                    ['name' => 'Ayam Geprek Sambal Matah', 'qty' => 16, 'revenue' => 336000],
                ],
                'worst_sellers' => [
                    ['name' => 'Es Jeruk Segar', 'qty' => 3, 'revenue' => 21000],
                    ['name' => 'Sup Ayam Hangat', 'qty' => 3, 'revenue' => 48000],
                    ['name' => 'Tahu Tempe Geprek', 'qty' => 4, 'revenue' => 48000],
                ],
                'suggested_bundle' => [
                    'title' => 'Paket Hemat Sore: Ayam Geprek Original + Es Jeruk Segar',
                    'promo_price' => 22000,
                ],
            ],
        ]);

        AgentExecutionLog::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'session_id' => $session1->id,
            'workflow_type' => 'chatbot',
            'step_order' => 1,
            'tool_name' => 'query_sales_performance',
            'input_payload' => ['period' => 'month'],
            'output_summary' => ['top' => 'Es Teh Manis', 'bottom' => 'Es Jeruk Segar'],
            'status' => AgentExecutionStatus::Success,
            'latency_ms' => 24,
        ]);

        ChatSession::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'title' => 'Evaluasi Kenaikan Harga Cabai Rawit',
        ]);
    }
}
