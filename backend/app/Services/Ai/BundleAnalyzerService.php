<?php

namespace App\Services\Ai;

use App\Enums\SaleStatus;
use App\Models\AiRecommendation;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Services\Catalog\HppCalculatorService;

class BundleAnalyzerService
{
    public function __construct(
        public HppCalculatorService $hppCalculator,
    ) {}

    /**
     * Menghitung pasangan Support & Lift dari histori transaksi POS sekaligus Cold-Start Best+Worst Seller Pairing.
     *
     * @return array{
     *     total_invoices: int,
     *     candidates: array<int, array<string, mixed>>,
     *     active_promo_names: array<int, string>
     * }
     */
    public function analyze(Restaurant $restaurant, float $minMargin = 0.30, int $limit = 6): array
    {
        $products = Product::forRestaurant($restaurant)
            ->where('is_active', true)
            ->with(['category:id,name', 'recipes.ingredient'])
            ->get()
            ->keyBy('id');

        if ($products->count() < 2) {
            return [
                'total_invoices' => 0,
                'candidates' => [],
                'active_promo_names' => [],
            ];
        }

        $hppMap = $this->hppCalculator->calculateForCollection($products);

        $sales = Sale::forRestaurant($restaurant)
            ->where('status', SaleStatus::Paid)
            ->where('transaction_date', '>=', now('Asia/Jakarta')->subDays(30)->startOfDay())
            ->with('details:id,sale_id,product_id,quantity')
            ->get();

        $totalInvoices = $sales->count();
        $qtyByProduct = [];
        $invoiceFreq = [];
        $pairFreq = [];

        foreach ($sales as $sale) {
            $presentIds = [];
            foreach ($sale->details as $detail) {
                $pid = $detail->product_id;
                if (! $products->has($pid)) {
                    continue;
                }
                $qtyByProduct[$pid] = ($qtyByProduct[$pid] ?? 0) + $detail->quantity;
                $presentIds[$pid] = true;
            }

            $uniqueIds = array_keys($presentIds);
            sort($uniqueIds);

            foreach ($uniqueIds as $pid) {
                $invoiceFreq[$pid] = ($invoiceFreq[$pid] ?? 0) + 1;
            }

            $count = count($uniqueIds);
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $pairKey = $uniqueIds[$i].'|'.$uniqueIds[$j];
                    $pairFreq[$pairKey] = ($pairFreq[$pairKey] ?? 0) + 1;
                }
            }
        }

        // Kumpulkan kombinasi produk yang sudah ada di promo aktif atau pending rekomendasi
        $existingSignatures = $this->collectExistingSignatures($restaurant);
        $activePromoNames = Promotion::forRestaurant($restaurant)->activeNow()->pluck('name')->all();

        // Ranking Best Seller & Worst Seller
        $ranked = $products->keys()->map(fn (string $pid): array => [
            'id' => $pid,
            'qty' => $qtyByProduct[$pid] ?? 0,
            'margin' => $hppMap[$pid]['margin'] ?? 0.0,
            'price' => (float) $products[$pid]->selling_price,
        ])->values()->all();

        $bestList = $ranked;
        usort($bestList, fn (array $a, array $b): int => [$b['qty'], $b['margin']] <=> [$a['qty'], $a['margin']]);

        $worstList = $ranked;
        usort($worstList, fn (array $a, array $b): int => [$a['qty'], $b['margin']] <=> [$b['qty'], $a['margin']]);

        $candidates = [];
        $seenCandidateSig = [];

        // 1. Strategi Best Seller + Worst Seller (prioritas utama mengangkat menu sepi)
        foreach (array_slice($bestList, 0, 4) as $anchor) {
            foreach (array_slice($worstList, 0, 4) as $slow) {
                if ($anchor['id'] === $slow['id']) {
                    continue;
                }

                $ids = [$anchor['id'], $slow['id']];
                $sig = $this->makeSignature($ids);
                if (isset($existingSignatures[$sig]) || isset($seenCandidateSig[$sig])) {
                    continue;
                }

                $pairKey = $anchor['id'] < $slow['id']
                    ? $anchor['id'].'|'.$slow['id']
                    : $slow['id'].'|'.$anchor['id'];
                [$support, $lift] = $this->computeSupportLift(
                    $pairFreq[$pairKey] ?? 0,
                    $invoiceFreq[$anchor['id']] ?? 0,
                    $invoiceFreq[$slow['id']] ?? 0,
                    $totalInvoices
                );

                $built = $this->buildCandidate(
                    [$products[$anchor['id']], $products[$slow['id']]],
                    $hppMap,
                    'Best + Worst Seller',
                    $minMargin,
                    $support,
                    $lift,
                    $anchor['qty'],
                    $slow['qty']
                );

                if ($built !== null) {
                    $candidates[] = $built;
                    $seenCandidateSig[$sig] = true;
                }
            }
        }

        // 2. Strategi Co-Occurrence (Support & Lift tinggi dari keranjang POS)
        arsort($pairFreq);
        foreach (array_slice($pairFreq, 0, 6, true) as $pairKey => $coCount) {
            [$idA, $idB] = explode('|', $pairKey);
            $sig = $this->makeSignature([$idA, $idB]);
            if (isset($existingSignatures[$sig]) || isset($seenCandidateSig[$sig])) {
                continue;
            }

            [$support, $lift] = $this->computeSupportLift(
                $coCount,
                $invoiceFreq[$idA] ?? 0,
                $invoiceFreq[$idB] ?? 0,
                $totalInvoices
            );

            $built = $this->buildCandidate(
                [$products[$idA], $products[$idB]],
                $hppMap,
                'Sering Dibeli Bersama',
                $minMargin,
                $support,
                $lift,
                $qtyByProduct[$idA] ?? 0,
                $qtyByProduct[$idB] ?? 0
            );

            if ($built !== null) {
                $candidates[] = $built;
                $seenCandidateSig[$sig] = true;
            }
        }

        // 3. Fallback jika semua pasangan 2-item sudah terpakai: buat paket 3-item Komplit (AOV Booster)
        if (count($candidates) < 2 && count($bestList) >= 3) {
            $top3Ids = [$bestList[0]['id'], $bestList[1]['id'], $worstList[0]['id']];
            $top3Ids = array_values(array_unique($top3Ids));
            if (count($top3Ids) >= 2) {
                $sig = $this->makeSignature($top3Ids);
                if (! isset($seenCandidateSig[$sig])) {
                    $bundleProducts = array_map(fn (string $id) => $products[$id], $top3Ids);
                    $built = $this->buildCandidate(
                        $bundleProducts,
                        $hppMap,
                        'Strategi Upsell AOV',
                        $minMargin,
                        0.0,
                        1.0,
                        $bestList[0]['qty'],
                        $worstList[0]['qty']
                    );
                    if ($built !== null) {
                        $candidates[] = $built;
                    }
                }
            }
        }

        return [
            'total_invoices' => $totalInvoices,
            'candidates' => array_slice($candidates, 0, $limit),
            'active_promo_names' => $activePromoNames,
        ];
    }

    /**
     * @param  array<int, Product>  $bundleProducts
     * @param  array<string, array<string, mixed>>  $hppMap
     * @return ?array<string, mixed>
     */
    private function buildCandidate(
        array $bundleProducts,
        array $hppMap,
        string $strategyTag,
        float $minMargin,
        float $support,
        float $lift,
        int $anchorQty,
        int $secondaryQty
    ): ?array {
        $normalPrice = 0.0;
        $totalHpp = 0.0;
        $items = [];

        foreach ($bundleProducts as $p) {
            $price = (float) $p->selling_price;
            $hpp = (float) ($hppMap[$p->id]['hpp'] ?? 0.0);
            $normalPrice += $price;
            $totalHpp += $hpp;
            $items[] = [
                'product_id' => $p->id,
                'name' => $p->name,
                'quantity' => 1,
                'item_role' => 'item',
                'unit_price' => $price,
            ];
        }

        if ($normalPrice <= 1000) {
            return null;
        }

        $roundingStep = (int) config('serbai.business.price_rounding_step', 500);
        // Hitung batas harga minimum aman agar margin >= minMargin
        $minSafePrice = $totalHpp > 0 ? ceil(($totalHpp / (1.0 - $minMargin)) / $roundingStep) * $roundingStep : $roundingStep;
        // Target diskon awal 12% dibulatkan ke Rp 500
        $targetPromo = floor(($normalPrice * 0.88) / $roundingStep) * $roundingStep;
        $promoPrice = max($minSafePrice, $targetPromo);

        // Pastikan harga promo minimal lebih murah Rp 1.000 dari harga normal
        if ($promoPrice >= $normalPrice) {
            $promoPrice = $normalPrice - $roundingStep;
        }
        if ($promoPrice <= $totalHpp || $promoPrice >= $normalPrice) {
            return null;
        }

        $discount = round($normalPrice - $promoPrice, 2);
        $estimatedMargin = $promoPrice > 0 ? round(($promoPrice - $totalHpp) / $promoPrice, 4) : 0.0;

        return [
            'strategy_tag' => $strategyTag,
            'items' => $items,
            'normal_price' => round($normalPrice, 2),
            'promo_price' => round($promoPrice, 2),
            'discount' => $discount,
            'total_hpp' => round($totalHpp, 2),
            'estimated_margin' => $estimatedMargin,
            'support' => $support,
            'lift' => $lift,
            'anchor_qty_30d' => $anchorQty,
            'secondary_qty_30d' => $secondaryQty,
        ];
    }

    /**
     * @return array{0: float, 1: float}
     */
    private function computeSupportLift(int $pairCount, int $freqA, int $freqB, int $totalInvoices): array
    {
        if ($totalInvoices <= 0 || $pairCount <= 0 || $freqA <= 0 || $freqB <= 0) {
            return [0.0, 1.0];
        }

        $support = round($pairCount / $totalInvoices, 4);
        $probA = $freqA / $totalInvoices;
        $probB = $freqB / $totalInvoices;
        $lift = ($probA * $probB) > 0 ? round($support / ($probA * $probB), 2) : 1.0;

        return [$support, $lift];
    }

    /**
     * @return array<string, true>
     */
    private function collectExistingSignatures(Restaurant $restaurant): array
    {
        $sigs = [];

        $promos = Promotion::forRestaurant($restaurant)->activeNow()->with('details')->get();
        foreach ($promos as $promo) {
            $ids = $promo->details->pluck('product_id')->all();
            if ($ids !== []) {
                $sigs[$this->makeSignature($ids)] = true;
            }
        }

        $pending = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->get();
        foreach ($pending as $rec) {
            $items = (array) ($rec->recommendation_data['items'] ?? []);
            $ids = array_filter(array_column($items, 'product_id'));
            if ($ids !== []) {
                $sigs[$this->makeSignature($ids)] = true;
            }
        }

        return $sigs;
    }

    /**
     * @param  array<int, string>  $productIds
     */
    private function makeSignature(array $productIds): string
    {
        $unique = array_values(array_unique($productIds));
        sort($unique);

        return implode('|', $unique);
    }
}
