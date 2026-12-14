<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the SajiRasa Bistro AI dashboard with dummy operational data.
     */
    public function index(): View
    {
        $priorities = [
            [
                'id' => 'prio-harga-salmon',
                'badge' => 'REKOMENDASI HARGA',
                'badge_theme' => 'rose',
                'title' => 'Salmon Mentai Rice Bowl',
                'highlight' => 'Rp 72.000 → Rp 78.000',
                'description' => 'Harga salmon naik 14%. Margin 40,0% → 44,6%.',
                'action_label' => 'Terapkan',
                'action_done_label' => 'Diterapkan',
                'reason' => 'Harga beli Fillet Salmon dari pemasok naik 14% minggu ini (Rp 165.000/kg → Rp 188.000/kg). Penyesuaian harga jual ke Rp 78.000 menjaga margin tetap di 44,6% tanpa menurunkan minat beli di segmen makan siang.',
            ],
            [
                'id' => 'prio-promo-bundling',
                'badge' => 'REKOMENDASI PROMO',
                'badge_theme' => 'amber',
                'title' => 'Kopi Gula Aren + Matcha',
                'highlight' => 'Paket Rp 62.000',
                'description' => 'Hemat Rp 5.000 bagi pelanggan. Berlaku 08.00–11.00.',
                'action_label' => 'Aktifkan',
                'action_done_label' => 'Aktif',
                'reason' => 'Jam 08.00–11.00 memiliki okupansi kursi 42% dengan rata-rata transaksi 1 item. Paket bundling Rp 62.000 berpotensi menaikkan average order value sebesar 24% di jam sepi pagi.',
            ],
            [
                'id' => 'prio-alternatif-santan',
                'badge' => 'ALTERNATIF BAHAN',
                'badge_theme' => 'emerald',
                'title' => 'Santan segar untuk Rendang',
                'highlight' => '18% lebih murah',
                'description' => 'Pemasok Mitra Tani. Coba sampel dulu untuk cek rasa.',
                'action_label' => 'Bandingkan',
                'action_done_label' => 'Dibandingkan',
                'reason' => 'Pemasok Mitra Tani menawarkan santan segar peras harian dengan harga Rp 23.000/liter dibandingkan pemasok saat ini Rp 28.000/liter. Estimasi penghematan HPP Rendang Daging Sapi sebesar Rp 2.100/porsi.',
            ],
        ];

        $kpis = [
            [
                'label' => 'Omzet hari ini',
                'value' => 'Rp 8.450.000',
                'subtext' => '+12% dari kemarin',
            ],
            [
                'label' => 'Pesanan',
                'value' => '142 struk',
                'subtext' => 'Rata-rata Rp 59.500/struk',
            ],
            [
                'label' => 'Margin kotor',
                'value' => '55,4%',
                'subtext' => 'Target 50%',
            ],
            [
                'label' => 'Estimasi hemat bulan ini',
                'value' => 'Rp 3.150.000',
                'subtext' => 'Dari 5 saran yang dipakai',
            ],
        ];

        $topMenus = [
            [
                'name' => 'Es Kopi Susu Gula Aren',
                'sold' => 48,
                'price' => 'Rp 25.000',
                'margin' => '62,9%',
                'status' => 'sehat',
                'status_theme' => 'emerald',
            ],
            [
                'name' => 'Rendang Daging Sapi',
                'sold' => 31,
                'price' => 'Rp 68.000',
                'margin' => '48,4%',
                'status' => 'di bawah target',
                'status_theme' => 'amber',
            ],
            [
                'name' => 'Salmon Mentai Rice Bowl',
                'sold' => 22,
                'price' => 'Rp 72.000',
                'margin' => '40,0%',
                'status' => 'di bawah target',
                'status_theme' => 'amber',
            ],
            [
                'name' => 'Matcha Tiramisu',
                'sold' => 19,
                'price' => 'Rp 42.000',
                'margin' => '52,5%',
                'status' => 'sehat',
                'status_theme' => 'emerald',
            ],
        ];

        $stockAlerts = [
            [
                'name' => 'Fillet Salmon',
                'detail' => 'Sisa 2,4 kg • menipis',
                'suggested_qty' => '8 kg',
                'supplier' => 'Segara Laut Nusantara',
            ],
            [
                'name' => 'Keju Mascarpone',
                'detail' => 'Sisa 1,8 kg • kedaluwarsa 4 hari lagi',
                'suggested_qty' => '3 kg',
                'supplier' => 'Dairy Prima',
            ],
        ];

        return view('dashboard', compact(
            'priorities',
            'kpis',
            'topMenus',
            'stockAlerts'
        ));
    }
}
