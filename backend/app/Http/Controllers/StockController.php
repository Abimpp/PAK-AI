<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class StockController extends Controller
{
    /**
     * Display the Stok & Belanja page with dummy inventory and shopping list data.
     */
    public function index(): View
    {
        $stocks = [
            [
                'id' => 'stk-salmon',
                'name' => 'Fillet Salmon Norwegia',
                'supplier' => 'Laut Segar Indo',
                'remaining' => '2,4 kg',
                'status_label' => 'Menipis',
                'status_theme' => 'amber',
                'filter_group' => 'perlu_beli',
                'price' => 290000,
                'unit' => 'kg',
                'default_order_qty' => 5,
                'price_change' => '+14%',
                'price_trend' => 'up',
            ],
            [
                'id' => 'stk-mascarpone',
                'name' => 'Keju Mascarpone Italia',
                'supplier' => 'Dairy Prima',
                'remaining' => '1,8 kg',
                'status_label' => 'H-4 Kedaluwarsa',
                'status_theme' => 'rose',
                'filter_group' => 'kedaluwarsa',
                'price' => 165000,
                'unit' => 'kg',
                'default_order_qty' => 2,
                'price_change' => 'Stabil',
                'price_trend' => 'flat',
            ],
            [
                'id' => 'stk-santan',
                'name' => 'Santan Kelapa Kental',
                'supplier' => 'Mitra Tani (Rekomendasi AI)',
                'remaining' => '8,5 lt',
                'status_label' => 'Hemat -18%',
                'status_theme' => 'emerald',
                'filter_group' => 'perlu_beli',
                'price' => 23000,
                'unit' => 'lt',
                'default_order_qty' => 12,
                'price_change' => '-18%',
                'price_trend' => 'down',
            ],
            [
                'id' => 'stk-daging',
                'name' => 'Daging Sapi Has Dalam',
                'supplier' => 'RPH Nusantara',
                'remaining' => '14 kg',
                'status_label' => 'Aman',
                'status_theme' => 'emerald',
                'filter_group' => 'aman',
                'price' => 145000,
                'unit' => 'kg',
                'default_order_qty' => 5,
                'price_change' => 'Stabil',
                'price_trend' => 'flat',
            ],
            [
                'id' => 'stk-susu',
                'name' => 'Susu Segar Pasteurisasi (2L)',
                'supplier' => 'Greenfields Mitra',
                'remaining' => '24 lt',
                'status_label' => 'Aman',
                'status_theme' => 'emerald',
                'filter_group' => 'aman',
                'price' => 17600,
                'unit' => 'lt',
                'default_order_qty' => 10,
                'price_change' => '-12%',
                'price_trend' => 'down',
            ],
            [
                'id' => 'stk-kopi',
                'name' => 'Biji Kopi Arabika Gayo',
                'supplier' => 'Kopi Aceh Mandiri',
                'remaining' => '8 kg',
                'status_label' => 'Aman',
                'status_theme' => 'emerald',
                'filter_group' => 'aman',
                'price' => 185000,
                'unit' => 'kg',
                'default_order_qty' => 3,
                'price_change' => '+4%',
                'price_trend' => 'up',
            ],
            [
                'id' => 'stk-matcha',
                'name' => 'Bubuk Matcha Uji Grade A',
                'supplier' => 'Kyoto Import',
                'remaining' => '1,2 kg',
                'status_label' => 'Aman',
                'status_theme' => 'emerald',
                'filter_group' => 'aman',
                'price' => 450000,
                'unit' => 'kg',
                'default_order_qty' => 1,
                'price_change' => 'Stabil',
                'price_trend' => 'flat',
            ],
            [
                'id' => 'stk-bumbu',
                'name' => 'Bumbu Halus & Lengkuas',
                'supplier' => 'Pasar Induk Segar',
                'remaining' => '4,5 kg',
                'status_label' => 'Aman',
                'status_theme' => 'emerald',
                'filter_group' => 'aman',
                'price' => 42000,
                'unit' => 'kg',
                'default_order_qty' => 4,
                'price_change' => 'Stabil',
                'price_trend' => 'flat',
            ],
        ];

        $initialCart = [
            [
                'id' => 'stk-salmon',
                'name' => 'Fillet Salmon Norwegia',
                'qty' => 5,
                'unit' => 'kg',
                'price' => 290000,
            ],
            [
                'id' => 'stk-santan',
                'name' => 'Santan Kelapa Kental',
                'qty' => 12,
                'unit' => 'lt',
                'price' => 23000,
            ],
        ];

        $counts = [
            'all' => count($stocks),
            'perlu_beli' => collect($stocks)->where('filter_group', 'perlu_beli')->count(),
            'kedaluwarsa' => collect($stocks)->where('filter_group', 'kedaluwarsa')->count(),
            'aman' => collect($stocks)->where('filter_group', 'aman')->count(),
        ];

        return view('stocks.index', compact('stocks', 'initialCart', 'counts'));
    }
}
