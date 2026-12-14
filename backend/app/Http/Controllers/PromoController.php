<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PromoController extends Controller
{
    /**
     * Display the Promo & Bundling page with dummy data and simulator options.
     */
    public function index(): View
    {
        $promos = [
            [
                'id' => 'promo-1',
                'title' => 'Kopi Gula Aren + Matcha Tiramisu',
                'status' => 'active',
                'schedule' => 'Berlaku 08.00–11.00',
                'normal_price' => 67000,
                'bundle_price' => 62000,
                'margin_nominal' => 35790,
                'margin_pct' => 57.7,
                'description' => '34 paket minggu ini • Hemat Rp 5.000 bagi pelanggan • Bantu habiskan stok mascarpone H-4.',
                'theme_bg' => '#4A2C1D',
                'theme_accent' => '#B45309',
            ],
            [
                'id' => 'promo-2',
                'title' => 'Rendang Sapi + Es Teh Tarik',
                'status' => 'active',
                'schedule' => 'Berlaku Sabtu–Minggu',
                'normal_price' => 88000,
                'bundle_price' => 78000,
                'margin_nominal' => 43050,
                'margin_pct' => 55.2,
                'description' => '18 paket minggu ini • Paket makan siang akhir pekan • Naikkan rata-rata struk +16%.',
                'theme_bg' => '#5C2C16',
                'theme_accent' => '#D97706',
            ],
            [
                'id' => 'promo-3',
                'title' => 'Paket Makan Siang: Rendang + Es Kopi Aren',
                'status' => 'draft',
                'schedule' => 'Jam Makan Siang (11.30–14.00)',
                'normal_price' => 93000,
                'bundle_price' => 84000,
                'margin_nominal' => 43430,
                'margin_pct' => 51.7,
                'description' => 'Proyeksi +18% order siang • Hemat Rp 9.000 tanpa menggerus stok salmon yang sedang menipis.',
                'theme_bg' => '#7A2E0E',
                'theme_accent' => '#EA580C',
            ],
            [
                'id' => 'promo-4',
                'title' => 'Sore Santai: Kopi Aren + Matcha',
                'status' => 'draft',
                'schedule' => 'Jam Sepi (14.00–17.00)',
                'normal_price' => 67000,
                'bundle_price' => 58000,
                'margin_nominal' => 31790,
                'margin_pct' => 54.8,
                'description' => 'Proyeksi +22% order sore • Menarik kunjungan sore hari sambil tetap menjaga margin di atas 50%.',
                'theme_bg' => '#166534',
                'theme_accent' => '#4ADE80',
            ],
        ];

        $mainMenus = [
            ['id' => 'rendang', 'name' => 'Rendang Daging Sapi', 'hpp' => 32500, 'price' => 68000],
            ['id' => 'salmon', 'name' => 'Salmon Mentai Rice Bowl', 'hpp' => 40200, 'price' => 72000],
            ['id' => 'matcha', 'name' => 'Matcha Tiramisu', 'hpp' => 18140, 'price' => 42000],
        ];

        $sideMenus = [
            ['id' => 'kopi-aren', 'name' => 'Es Kopi Susu Gula Aren', 'hpp' => 8070, 'price' => 25000],
            ['id' => 'teh-tarik', 'name' => 'Es Teh Tarik', 'hpp' => 4950, 'price' => 20000],
            ['id' => 'matcha-tiramisu', 'name' => 'Matcha Tiramisu', 'hpp' => 18140, 'price' => 42000],
        ];

        return view('promos.index', compact('promos', 'mainMenus', 'sideMenus'));
    }
}
