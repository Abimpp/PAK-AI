<?php

namespace App\Services\CuanJujur;

class BusinessCalculator
{
    public static function effectiveUnitPrice(float $unitPrice, float $wasteRate = 0.0): float
    {
        $w = max(0.0, min(0.95, $wasteRate));
        return $unitPrice / (1 - $w);
    }

    public static function markup(float $price, float $hpp): float
    {
        return $hpp > 0 ? ($price - $hpp) / $hpp : 0.0;
    }

    public static function breakEvenPortions(float $fixedCostMonthly, float $price, float $hpp): ?int
    {
        $profit = $price - $hpp;
        if ($fixedCostMonthly <= 0) {
            return 0;
        }
        return $profit > 0 ? (int) ceil($fixedCostMonthly / $profit) : null;
    }

    public static function cashSummary(iterable $txs, float $openingBalance = 0.0): array
    {
        $totalIn = 0.0;
        $totalOut = 0.0;
        $sales = 0.0;
        $rawMaterials = 0.0;
        $nonOperatingOut = 0.0;

        foreach ($txs as $tx) {
            $status = $tx->status ?? $tx['status'] ?? 'posted';
            if ($status === 'void') {
                continue;
            }
            $type = $tx->type ?? $tx['type'] ?? '';
            $cat = $tx->category ?? $tx['category'] ?? '';
            $amount = (float) ($tx->amount ?? $tx['amount'] ?? 0);

            if ($type === 'in') {
                $totalIn += $amount;
                if ($cat === 'penjualan') {
                    $sales += $amount;
                }
            } elseif ($type === 'out') {
                $totalOut += $amount;
                if ($cat === 'belanja_bahan') {
                    $rawMaterials += $amount;
                }
                if (in_array($cat, ['cicilan', 'prive'], true)) {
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
     * @param array<int, array{name:string, weight:float, options:array<int, array{label:string, qty:float, unit_price:float, waste_rate?:float, quality:float}>}> $slots
     */
    public static function simulateIngredients(
        array $slots,
        float $wCost = 0.5,
        float $wQuality = 0.5,
        ?float $maxHpp = null,
        ?float $minQuality = null,
        float $extraBatchCost = 0.0,
        int $batchPortions = 1
    ): array {
        $slots = array_values(array_filter($slots, fn ($s) => !empty($s['options'])));
        if (!$slots) {
            return [];
        }

        $wSum = max(0.0001, $wCost + $wQuality);
        $nwCost = max(0.0, $wCost) / $wSum;
        $nwQual = max(0.0, $wQuality) / $wSum;
        $portions = max(1, $batchPortions);

        $combos = [[]];
        foreach ($slots as $slot) {
            $next = [];
            foreach ($combos as $c) {
                foreach ($slot['options'] as $opt) {
                    $next[] = array_merge($c, [[
                        'slot' => $slot['name'],
                        'weight' => max(0.01, (float) ($slot['weight'] ?? 1)),
                        'option' => $opt,
                    ]]);
                    if (count($next) >= 500) {
                        break 2;
                    }
                }
            }
            $combos = $next;
        }

        $rows = [];
        foreach ($combos as $picks) {
            $batchCost = $extraBatchCost;
            $qNum = 0.0;
            $qDen = 0.0;
            $choices = [];

            foreach ($picks as $p) {
                $opt = $p['option'];
                $eff = self::effectiveUnitPrice((float) $opt['unit_price'], (float) ($opt['waste_rate'] ?? 0));
                $batchCost += (float) $opt['qty'] * $eff;
                $qNum += (float) $opt['quality'] * $p['weight'];
                $qDen += $p['weight'];
                $choices[] = $p['slot'] . ': ' . $opt['label'];
            }

            $hpp = round($batchCost / $portions, 2);
            $q = $qDen > 0 ? round($qNum / $qDen, 4) : 0.0;
            $violations = [];
            if ($maxHpp !== null && $hpp > $maxHpp) {
                $violations[] = 'HPP melebihi Rp' . number_format($maxHpp, 0, ',', '.');
            }
            if ($minQuality !== null && $q < $minQuality) {
                $violations[] = 'Kualitas di bawah ' . $minQuality;
            }

            $rows[] = [
                'choices' => $choices,
                'hpp' => $hpp,
                'q' => $q,
                'violations' => $violations,
                'compliant' => empty($violations),
                'labels' => [],
            ];
        }

        $hppMin = min(array_column($rows, 'hpp'));
        $hppMax = max(array_column($rows, 'hpp'));
        $qMin = min(array_column($rows, 'q'));
        $qMax = max(array_column($rows, 'q'));

        foreach ($rows as &$r) {
            $costScore = $hppMax > $hppMin ? 1 - (($r['hpp'] - $hppMin) / ($hppMax - $hppMin)) : 1.0;
            $qualScore = $qMax > $qMin ? (($r['q'] - $qMin) / ($qMax - $qMin)) : 1.0;
            $r['cost_score'] = round($costScore, 4);
            $r['quality_score'] = round($qualScore, 4);
            $r['final_score'] = round(100 * ($nwCost * $costScore + $nwQual * $qualScore), 1);
            $r['q'] = round($r['q'], 2);
        }
        unset($r);

        usort($rows, function ($a, $b) {
            if ($a['compliant'] !== $b['compliant']) {
                return $a['compliant'] ? -1 : 1;
            }
            if ($b['final_score'] !== $a['final_score']) {
                return $b['final_score'] <=> $a['final_score'];
            }
            return $a['hpp'] <=> $b['hpp'];
        });

        if ($rows) {
            $rows[0]['labels'][] = 'Rekomendasi Terbaik';
            $minHppVal = min(array_column($rows, 'hpp'));
            $maxQVal = max(array_column($rows, 'q'));
            foreach ($rows as $idx => &$r) {
                if ($r['hpp'] === $minHppVal) {
                    $r['labels'][] = 'Paling Hemat';
                    break;
                }
            }
            unset($r);
            foreach ($rows as $idx => &$r) {
                if ($r['q'] === $maxQVal) {
                    $r['labels'][] = 'Kualitas Terbaik';
                    break;
                }
            }
            unset($r);
            if (count($rows) > 1) {
                $rows[count($rows) - 1]['labels'][] = 'Opsi Terakhir';
            }
        }

        return $rows;
    }

    public static function calculateBundle(
        float $priceA,
        float $hppA,
        float $priceB,
        float $hppB,
        float $minMargin = 0.30,
        float $desiredDiscount = 0.10,
        int $sharedOrders = 0
    ): array {
        $normalPrice = round($priceA + $priceB, 2);
        $bundleHpp = round($hppA + $hppB, 2);
        $denom = 1 - $minMargin;
        $minPrice = $denom > 0 ? (int) (ceil(round($bundleHpp / $denom, 2) / 500) * 500) : null;
        $maxDiscount = ($minPrice !== null && $normalPrice > 0)
            ? max(0.0, round(1 - ($minPrice / $normalPrice), 4))
            : 0.0;
        $safe = $maxDiscount > 0;
        $appliedDiscount = $safe ? min(max(0.0, $desiredDiscount), $maxDiscount) : 0.0;
        $bundlePrice = (int) round($normalPrice * (1 - $appliedDiscount));
        $bundleMargin = $bundlePrice > 0 ? round(($bundlePrice - $bundleHpp) / $bundlePrice, 4) : 0.0;

        return [
            'normal_price' => (int) $normalPrice,
            'bundle_hpp' => $bundleHpp,
            'min_price' => $minPrice,
            'max_discount' => $maxDiscount,
            'applied_discount' => round($appliedDiscount, 4),
            'bundle_price' => $bundlePrice,
            'bundle_margin' => $bundleMargin,
            'profit_potential' => round($sharedOrders * ($bundlePrice - $bundleHpp), 2),
            'safe' => $safe,
        ];
    }

    /**
     * Hitung rekomendasi pasangan bundle otomatis dari nota penjualan (Support & Lift).
     *
     * @param iterable<int, object|array> $paidDetails baris detail dari nota berstatus paid (sale_id, menu_id)
     * @param array<int, array{menu_id:int, name:string, price:int|float, cost:float}> $menusById
     */
    public static function bundleRecommendationsFromSales(
        iterable $paidDetails,
        array $menusById,
        float $minMargin = 0.30,
        float $desiredDiscount = 0.10
    ): array {
        $orders = [];
        foreach ($paidDetails as $d) {
            $saleId = (int) ($d->sale_id ?? $d['sale_id'] ?? 0);
            $menuId = (int) ($d->menu_id ?? $d['menu_id'] ?? 0);
            if ($saleId > 0 && isset($menusById[$menuId])) {
                $orders[$saleId][$menuId] = true;
            }
        }

        $totalOrders = count($orders);
        if ($totalOrders === 0) {
            return [];
        }

        $itemCounts = [];
        $pairCounts = [];
        foreach ($orders as $menuSet) {
            $ids = array_keys($menuSet);
            sort($ids);
            foreach ($ids as $id) {
                $itemCounts[$id] = ($itemCounts[$id] ?? 0) + 1;
            }
            $n = count($ids);
            for ($i = 0; $i < $n; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    $key = $ids[$i] . '-' . $ids[$j];
                    $pairCounts[$key] = ($pairCounts[$key] ?? 0) + 1;
                }
            }
        }

        $recs = [];
        foreach ($pairCounts as $key => $shared) {
            [$a, $b] = array_map('intval', explode('-', $key));
            $mA = $menusById[$a];
            $mB = $menusById[$b];
            $calc = self::calculateBundle(
                (float) $mA['price'],
                (float) $mA['cost'],
                (float) $mB['price'],
                (float) $mB['cost'],
                $minMargin,
                $desiredDiscount,
                $shared
            );
            if (!$calc['safe']) {
                continue;
            }

            $support = $shared / $totalOrders;
            $pA = ($itemCounts[$a] ?? 0) / $totalOrders;
            $pB = ($itemCounts[$b] ?? 0) / $totalOrders;
            $lift = ($pA * $pB) > 0 ? round($support / ($pA * $pB), 2) : 0.0;

            $recs[] = array_merge($calc, [
                'menu_a_id' => $a,
                'menu_b_id' => $b,
                'menu_a_name' => $mA['name'],
                'menu_b_name' => $mB['name'],
                'shared_orders' => $shared,
                'total_orders' => $totalOrders,
                'support' => round($support, 4),
                'lift' => $lift,
            ]);
        }

        usort($recs, function ($x, $y) {
            if ($y['profit_potential'] !== $x['profit_potential']) {
                return $y['profit_potential'] <=> $x['profit_potential'];
            }
            return $y['lift'] <=> $x['lift'];
        });

        return $recs;
    }
}
