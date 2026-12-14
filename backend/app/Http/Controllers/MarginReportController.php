<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class MarginReportController extends Controller
{
    /**
     * Display the Laporan Margin page with dummy monthly and 7-day data.
     */
    public function index(): View
    {
        $periods = [
            'month' => [
                'impact_label' => 'Total dampak bulan ini',
                'impact_count' => '5 dipakai',
                'impact_total' => 'Rp 3.150.000',
                'kpis' => [
                    [
                        'label' => 'Total omzet',
                        'value' => 'Rp 214.800.000',
                        'subtext' => '+11,4% dari bulan lalu',
                        'subtext_class' => 'text-[#15803D]',
                    ],
                    [
                        'label' => 'Total HPP bahan',
                        'value' => 'Rp 95.800.000',
                        'subtext' => '44,6% dari omzet',
                        'subtext_class' => 'text-[#78716C]',
                    ],
                    [
                        'label' => 'Margin kotor',
                        'value' => 'Rp 119.000.000',
                        'subtext' => '55,4% • di atas target 50%',
                        'subtext_class' => 'text-[#78716C]',
                    ],
                    [
                        'label' => 'Hemat dari saran AI',
                        'value' => 'Rp 3.150.000',
                        'subtext' => 'Dari 5 saran yang dipakai',
                        'subtext_class' => 'text-[#78716C]',
                    ],
                ],
                'menus' => [
                    [
                        'name' => 'Es Kopi Susu Gula Aren',
                        'sold' => 512,
                        'total_hpp' => 'Rp 4.131.840',
                        'gross_margin' => 'Rp 8.668.160',
                        'margin_pct' => '67,7%',
                        'status' => 'sehat',
                        'status_theme' => 'emerald',
                    ],
                    [
                        'name' => 'Rendang Daging Sapi Nusantara',
                        'sold' => 168,
                        'total_hpp' => 'Rp 5.460.000',
                        'gross_margin' => 'Rp 5.964.000',
                        'margin_pct' => '52,2%',
                        'status' => 'sehat',
                        'status_theme' => 'emerald',
                    ],
                    [
                        'name' => 'Artisanal Matcha Tiramisu',
                        'sold' => 216,
                        'total_hpp' => 'Rp 3.918.240',
                        'gross_margin' => 'Rp 5.153.760',
                        'margin_pct' => '56,8%',
                        'status' => 'sehat',
                        'status_theme' => 'emerald',
                    ],
                    [
                        'name' => 'Salmon Mentai Rice Bowl',
                        'sold' => 140,
                        'total_hpp' => 'Rp 5.628.000',
                        'gross_margin' => 'Rp 4.452.000',
                        'margin_pct' => '44,2%',
                        'status' => 'di bawah target',
                        'status_theme' => 'amber',
                    ],
                ],
                'ai_impacts' => [
                    ['title' => 'Bundling Kopi + Matcha', 'sub' => 'Promo aktif di POS', 'amount' => '+Rp 1.240.000'],
                    ['title' => 'Bundling Rendang + Teh', 'sub' => 'Promo aktif di POS', 'amount' => '+Rp 980.000'],
                    ['title' => 'Penyesuaian Harga Salmon', 'sub' => 'Saran harga diterapkan', 'amount' => '+Rp 496.400'],
                    ['title' => 'Kemasan Susu 2L (Jerigen)', 'sub' => 'Hemat Rp 650/gelas', 'amount' => '+Rp 332.800'],
                    ['title' => 'Santan Mitra Tani (-18%)', 'sub' => 'Hemat Rp 600/porsi', 'amount' => '+Rp 100.800'],
                ],
            ],
            '7days' => [
                'impact_label' => 'Total dampak 7 hari',
                'impact_count' => '5 dipakai',
                'impact_total' => 'Rp 790.000',
                'kpis' => [
                    [
                        'label' => 'Total omzet',
                        'value' => 'Rp 54.200.000',
                        'subtext' => '+8,2% dari minggu lalu',
                        'subtext_class' => 'text-[#15803D]',
                    ],
                    [
                        'label' => 'Total HPP bahan',
                        'value' => 'Rp 24.060.000',
                        'subtext' => '44,4% dari omzet',
                        'subtext_class' => 'text-[#78716C]',
                    ],
                    [
                        'label' => 'Margin kotor',
                        'value' => 'Rp 30.140.000',
                        'subtext' => '55,6% • di atas target 50%',
                        'subtext_class' => 'text-[#78716C]',
                    ],
                    [
                        'label' => 'Hemat dari saran AI',
                        'value' => 'Rp 790.000',
                        'subtext' => 'Dari 5 saran yang dipakai',
                        'subtext_class' => 'text-[#78716C]',
                    ],
                ],
                'menus' => [
                    [
                        'name' => 'Es Kopi Susu Gula Aren',
                        'sold' => 128,
                        'total_hpp' => 'Rp 1.032.960',
                        'gross_margin' => 'Rp 2.167.040',
                        'margin_pct' => '67,7%',
                        'status' => 'sehat',
                        'status_theme' => 'emerald',
                    ],
                    [
                        'name' => 'Rendang Daging Sapi Nusantara',
                        'sold' => 42,
                        'total_hpp' => 'Rp 1.365.000',
                        'gross_margin' => 'Rp 1.491.000',
                        'margin_pct' => '52,2%',
                        'status' => 'sehat',
                        'status_theme' => 'emerald',
                    ],
                    [
                        'name' => 'Artisanal Matcha Tiramisu',
                        'sold' => 54,
                        'total_hpp' => 'Rp 979.560',
                        'gross_margin' => 'Rp 1.288.440',
                        'margin_pct' => '56,8%',
                        'status' => 'sehat',
                        'status_theme' => 'emerald',
                    ],
                    [
                        'name' => 'Salmon Mentai Rice Bowl',
                        'sold' => 35,
                        'total_hpp' => 'Rp 1.407.000',
                        'gross_margin' => 'Rp 1.113.000',
                        'margin_pct' => '44,2%',
                        'status' => 'di bawah target',
                        'status_theme' => 'amber',
                    ],
                ],
                'ai_impacts' => [
                    ['title' => 'Bundling Kopi + Matcha', 'sub' => 'Promo aktif di POS', 'amount' => '+Rp 310.000'],
                    ['title' => 'Bundling Rendang + Teh', 'sub' => 'Promo aktif di POS', 'amount' => '+Rp 245.000'],
                    ['title' => 'Penyesuaian Harga Salmon', 'sub' => 'Saran harga diterapkan', 'amount' => '+Rp 126.000'],
                    ['title' => 'Kemasan Susu 2L (Jerigen)', 'sub' => 'Hemat Rp 650/gelas', 'amount' => '+Rp 83.200'],
                    ['title' => 'Santan Mitra Tani (-18%)', 'sub' => 'Hemat Rp 600/porsi', 'amount' => '+Rp 25.800'],
                ],
            ],
        ];

        return view('reports.margin', compact('periods'));
    }
}
