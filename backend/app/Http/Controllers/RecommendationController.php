<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class RecommendationController extends Controller
{
    /**
     * Display the Rekomendasi AI page with dummy recommendations.
     */
    public function index(): View
    {
        $recommendations = [
            [
                'id' => 'rec-1',
                'category' => 'Bahan',
                'badge_theme' => 'emerald',
                'title' => 'Mix Salmon Fillet & Belly untuk Salmon Mentai',
                'highlight' => 'HPP Rp 40.200 → Rp 35.400',
                'description' => 'Harga fillet salmon naik +14% dalam 30 hari terakhir; kombinasi 60% fillet + 40% belly hemat Rp 4.800/porsi.',
            ],
            [
                'id' => 'rec-2',
                'category' => 'Harga',
                'badge_theme' => 'amber',
                'title' => 'Naikkan Harga Salmon Mentai Rice Bowl',
                'highlight' => 'Rp 72.000 → Rp 78.000',
                'description' => 'Margin saat ini 44,2% (di bawah target 50%) akibat lonjakan harga fillet salmon Norwegia.',
            ],
            [
                'id' => 'rec-3',
                'category' => 'Promo',
                'badge_theme' => 'rose',
                'title' => 'Bundling Kopi Gula Aren + Matcha Tiramisu',
                'highlight' => 'Harga paket Rp 62.000 (hemat Rp 5.000)',
                'description' => 'Mendorong penjualan pagi 08.00–11.00 dan menghabiskan stok keju mascarpone yang tersisa H-4.',
            ],
            [
                'id' => 'rec-4',
                'category' => 'Promo',
                'badge_theme' => 'rose',
                'title' => 'Paket Akhir Pekan Rendang Sapi + Es Teh Tarik',
                'highlight' => 'Harga paket Rp 78.000 (diskon 10%)',
                'description' => 'Meningkatkan rata-rata struk makan siang Sabtu–Minggu dengan margin tetap di atas target 50%.',
            ],
            [
                'id' => 'rec-5',
                'category' => 'Bahan',
                'badge_theme' => 'emerald',
                'title' => 'Ganti Kemasan Susu Segar ke Jerigen 2 Liter',
                'highlight' => 'HPP Kopi Rp 8.070 → Rp 7.420',
                'description' => 'Mengurangi biaya susu segar Rp 650/gelas untuk menu terlaris (128 gelas/minggu) tanpa mengubah rasa.',
            ],
            [
                'id' => 'rec-6',
                'category' => 'Bahan',
                'badge_theme' => 'emerald',
                'title' => 'Santan Segar Pemasok Mitra Tani untuk Rendang',
                'highlight' => 'HPP Rendang Rp 32.500 → Rp 31.900',
                'description' => 'Santan peras harian 18% lebih murah dibanding pemasok saat ini; hemat Rp 600/porsi.',
            ],
            [
                'id' => 'rec-7',
                'category' => 'Harga',
                'badge_theme' => 'amber',
                'title' => 'Sesuaikan Harga Rendang Daging Sapi Nusantara',
                'highlight' => 'Rp 68.000 → Rp 72.000',
                'description' => 'Permintaan stabil tinggi (42 porsi/minggu); penyesuaian Rp 4.000 menaikkan margin kotor ke 54,9%.',
            ],
            [
                'id' => 'rec-8',
                'category' => 'Harga',
                'badge_theme' => 'amber',
                'title' => 'Tambah Opsi Upsize Es Kopi Susu (Large 500ml)',
                'highlight' => 'Harga Rp 32.000 (margin 71,2%)',
                'description' => 'Tambahan biaya bahan hanya Rp 1.150 untuk kenaikan harga jual Rp 7.000/gelas.',
            ],
            [
                'id' => 'rec-9',
                'category' => 'Promo',
                'badge_theme' => 'rose',
                'title' => 'Flash Sale Matcha Tiramisu Jam 15.00–17.00',
                'highlight' => 'Diskon 15% menjadi Rp 35.700',
                'description' => 'Mengoptimalkan penjualan sore dan mencegah waste bahan keju mascarpone sebelum kedaluwarsa.',
            ],
        ];

        $counts = [
            'Semua' => count($recommendations),
            'Harga' => collect($recommendations)->where('category', 'Harga')->count(),
            'Promo' => collect($recommendations)->where('category', 'Promo')->count(),
            'Bahan' => collect($recommendations)->where('category', 'Bahan')->count(),
        ];

        return view('recommendations.index', compact('recommendations', 'counts'));
    }
}
