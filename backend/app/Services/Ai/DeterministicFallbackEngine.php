<?php

namespace App\Services\Ai;

use App\Support\Format;

class DeterministicFallbackEngine
{
    /**
     * Menyusun judul & penjelasan bundling deterministik berbasis angka nyata saat Gemini API tidak tersedia.
     *
     * @param  array<string, mixed>  $candidate
     * @return array{title: string, explanation: string, strategy_tag: string}
     */
    public function narrateBundle(array $candidate): array
    {
        $items = (array) ($candidate['items'] ?? []);
        $names = array_map(fn (array $i): string => (string) $i['name'], $items);
        $joined = implode(' + ', $names);
        $tag = (string) ($candidate['strategy_tag'] ?? 'Best + Worst Seller');
        $promoPrice = Format::rupiah((float) ($candidate['promo_price'] ?? 0));
        $discount = Format::rupiah((float) ($candidate['discount'] ?? 0));
        $marginPct = Format::percent((float) ($candidate['estimated_margin'] ?? 0), 0);

        $prefix = match ($tag) {
            'Sering Dibeli Bersama' => 'Paket Favorit Pelanggan',
            'Strategi Upsell AOV' => 'Paket Komplit Hemat',
            default => 'Paket Bundling Cerdas',
        };

        $anchorName = $names[0] ?? 'Menu Utama';
        $secondaryName = $names[1] ?? 'Menu Pendamping';
        $anchorQty = (int) ($candidate['anchor_qty_30d'] ?? 0);
        $secondaryQty = (int) ($candidate['secondary_qty_30d'] ?? 0);

        $explanation = $tag === 'Best + Worst Seller'
            ? "{$anchorName} memiliki performa tinggi ({$anchorQty} porsi/30 hari), sedangkan {$secondaryName} masih rendah ({$secondaryQty} porsi). Bundling {$promoPrice} (diskon {$discount}) mendorong perputaran menu lambat sambil menjaga estimasi margin aman di {$marginPct}."
            : "Kombinasi {$joined} dengan harga spesial {$promoPrice} (hemat {$discount}) dirancang untuk meningkatkan rata-rata nilai struk (AOV) sambil menjaga margin tetap sehat di {$marginPct}.";

        return [
            'title' => "{$prefix}: {$joined}",
            'explanation' => $explanation,
            'strategy_tag' => $tag,
        ];
    }

    /**
     * Menyusun kandidat substitusi bahan baku realistis untuk UMKM kuliner Indonesia bila Gemini offline.
     *
     * @return array{alternative_name: string, estimated_price_per_unit: float, quality_score: float, quality_impact_note: string}
     */
    public function suggestIngredientAlternative(string $ingredientName, float $currentBasePrice, string $unit): array
    {
        $lower = mb_strtolower($ingredientName);

        if (str_contains($lower, 'cabai') || str_contains($lower, 'cabe')) {
            return [
                'alternative_name' => 'Kombinasi 65% Cabai Rawit Merah + 35% Cabai Merah Keriting',
                'estimated_price_per_unit' => round($currentBasePrice * 0.76, 4),
                'quality_score' => 8.3,
                'quality_impact_note' => 'Dampak rasa sangat rendah — tingkat kepedasan tetap 90%+ serupa dengan aroma sambal bawang lebih gurih.',
            ];
        }

        if (str_contains($lower, 'minyak')) {
            return [
                'alternative_name' => 'Minyak Goreng Sawit CP8 Kemasan Refill 5L / Jerigen',
                'estimated_price_per_unit' => round($currentBasePrice * 0.75, 4),
                'quality_score' => 8.1,
                'quality_impact_note' => 'Hasil gorengan tetap renyah pada suhu 175°C dengan titik asap stabil dan biaya per porsi lebih hemat.',
            ];
        }

        if (str_contains($lower, 'keju') || str_contains($lower, 'mozzarella')) {
            return [
                'alternative_name' => 'Blend 70% Mozzarella Lokal Food-Grade + 30% Quick-Melt Cheddar',
                'estimated_price_per_unit' => round($currentBasePrice * 0.78, 4),
                'quality_score' => 8.4,
                'quality_impact_note' => 'Lelehan keju tetap elastis saat dibakar dengan rasa gurih lebih kaya untuk menjaga margin menu premium.',
            ];
        }

        if (str_contains($lower, 'ayam')) {
            return [
                'alternative_name' => 'Kemitraan Pemasok Ayam Potong Karkas Grosir Harian',
                'estimated_price_per_unit' => round($currentBasePrice * 0.88, 4),
                'quality_score' => 8.5,
                'quality_impact_note' => 'Kualitas daging segar tetap konsisten dengan potongan harga volume pembelian harian.',
            ];
        }

        return [
            'alternative_name' => "{$ingredientName} Kemasan Grosir / Pemasok Alternatif",
            'estimated_price_per_unit' => round($currentBasePrice * 0.84, 4),
            'quality_score' => 8.0,
            'quality_impact_note' => "Pengadaan kemasan grosir {$unit} menurunkan beban HPP tanpa mengubah standar rasa utama.",
        ];
    }

    /**
     * Jawaban fallback deterministik berbasis hasil tool nyata untuk AI Chatbot.
     *
     * @param  array<string, mixed>  $toolOutputs
     */
    public function narrateChatReply(string $question, array $toolOutputs): string
    {
        $lines = [];

        if (isset($toolOutputs['query_sales_performance'])) {
            $s = $toolOutputs['query_sales_performance'];
            $lines[] = 'Berdasarkan data transaksi kasir ('.$s['date_range'].'), total penjualan mencapai **'.Format::rupiah($s['total_revenue']).'** dari **'.$s['paid_transactions'].' transaksi** (rata-rata '.Format::rupiah($s['average_order_value']).'/nota).';

            $best = $s['best_sellers'][0] ?? null;
            $worst = $s['worst_sellers'][0] ?? null;
            if ($best) {
                $lines[] = "• Menu terlaris (Best Seller): **{$best['name']}** ({$best['quantity_sold']} terjual, omzet ".Format::rupiah($best['revenue']).').';
            }
            if ($worst) {
                $lines[] = "• Menu paling lambat (Worst Seller): **{$worst['name']}** ({$worst['quantity_sold']} terjual).";
            }
        }

        if (isset($toolOutputs['query_cashflow_and_target'])) {
            $c = $toolOutputs['query_cashflow_and_target'];
            $sum = $c['cash_summary'];
            $lines[] = 'Ringkasan Buku Arus Kas: Kas Masuk **'.Format::rupiah($sum['total_in']).'**, Kas Keluar **'.Format::rupiah($sum['total_out']).'**, Saldo Akhir **'.Format::rupiah($sum['ending_balance']).'** (Margin kas bersih '.Format::percent($sum['net_cash_margin'], 1).').';

            if (! empty($c['profit_target'])) {
                $t = $c['profit_target'];
                $lines[] = 'Progres Target Profit: **'.Format::rupiah($t['achieved_profit']).'** dari target **'.Format::rupiah($t['target_amount'])."** ({$t['progress_percent']}%). Kebutuhan tambahan sekitar **".Format::rupiah($t['needed_per_day']).'/hari**.';
            }
        }

        if (isset($toolOutputs['detect_ingredient_anomalies'])) {
            $a = $toolOutputs['detect_ingredient_anomalies']['alerts'];
            $lowCount = $a['summary']['low_stock_count'] ?? 0;
            $spikeCount = $a['summary']['price_spike_count'] ?? 0;
            $lines[] = "Pantauan Bahan Baku: ditemukan **{$lowCount} bahan di bawah stok minimum** dan **{$spikeCount} bahan mengalami lonjakan harga >15%**.";
        }

        if (isset($toolOutputs['simulate_delivery_price'])) {
            $d = $toolOutputs['simulate_delivery_price'];
            $lines[] = 'Simulasi Harga Ojek Online (PAK-AI gratis Rp 0; perhitungan ini khusus komisi ojol pihak ketiga '.$d['commission_percent'].'% & diskon '.$d['discount_percent'].'%): untuk menerima bersih **'.Format::rupiah($d['target_net_with_packaging']).'**, pasang harga tayang **'.Format::rupiah($d['recommended_display_price']).'**.';
        }

        if (isset($toolOutputs['list_products_with_hpp']) && $lines === []) {
            $prods = $toolOutputs['list_products_with_hpp']['products'] ?? [];
            if ($prods !== []) {
                usort($prods, fn (array $a, array $b): int => $a['margin'] <=> $b['margin']);
                $lowest = $prods[0];
                $lines[] = "Menu dengan margin paling tipis saat ini adalah **{$lowest['name']}** (Margin ".Format::percent($lowest['margin'], 1).', HPP '.Format::rupiah($lowest['hpp']).', Harga Jual '.Format::rupiah($lowest['selling_price']).').';
            }
        }

        if ($lines === []) {
            return 'Data restoran Anda sudah tersinkron. Tanyakan performa menu terlaris/sepi, arus kas, bahan baku naik harga, atau simulasi harga ojek online untuk analisis lebih spesifik.';
        }

        return implode("\n\n", $lines);
    }
}
