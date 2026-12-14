<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class RecipeController extends Controller
{
    /**
     * Display the Buku Resep & Kalkulasi HPP page with dummy data.
     */
    public function index(): View
    {
        $recipes = [
            [
                'id' => 'rendang-daging-sapi',
                'name' => 'Rendang Daging Sapi Nusantara',
                'category' => 'Makanan',
                'category_badge' => 'Makanan Utama',
                'description' => 'Potongan has dalam dimasak perlahan dengan santan segar dan 11 rempah pilihan. Menu terlaris untuk makan siang dan malam.',
                'cook_time' => '45 menit',
                'portion' => '1 Porsi (240 gr)',
                'weekly_sales' => '42 porsi / minggu',
                'hpp' => 32500,
                'price' => 68000,
                'theme_bg' => '#5C2C16',
                'theme_accent' => '#D97706',
                'ai_suggestions' => [
                    [
                        'type' => 'ingredient',
                        'title' => 'Optimasi Santan Kelapa Segar',
                        'description' => 'Pemasok Mitra Tani (18% lebih murah) — hemat Rp 600/porsi.',
                        'button_label' => 'Hemat Bahan',
                        'button_style' => 'outline',
                    ],
                    [
                        'type' => 'promo',
                        'title' => 'Paket Bundling Akhir Pekan',
                        'description' => 'Bundling Es Teh Tarik Rp 78.000 — proyeksi +16% omzet.',
                        'button_label' => 'Aktifkan Promo',
                        'button_style' => 'solid',
                    ],
                ],
                'ingredients' => [
                    ['name' => 'Daging Sapi Has Dalam', 'amount' => '180 gr', 'cost' => 26100],
                    ['name' => 'Santan Kelapa Kental', 'amount' => '120 ml', 'cost' => 3360],
                    ['name' => 'Bumbu Halus & Lengkuas', 'amount' => '45 gr', 'cost' => 1890],
                    ['name' => 'Serai, Daun Jeruk & Kunyit', 'amount' => '15 gr', 'cost' => 450],
                    ['name' => 'Kelapa Parut Sangrai (Serundeng)', 'amount' => '20 gr', 'cost' => 700],
                ],
                'steps' => [
                    'Tumis bumbu halus bersama serai, daun jeruk, dan lengkuas hingga harum dan matang.',
                    'Masukkan potongan daging has dalam, aduk rata hingga daging berubah warna.',
                    'Tuang santan kelapa kental secara bertahap sambil diaduk perlahan agar santan tidak pecah.',
                    'Masak dengan api kecil selama 35–45 menit hingga kuah menyusut dan bumbu meresap, lalu taburkan serundeng.',
                ],
            ],
            [
                'id' => 'es-kopi-susu-gula-aren',
                'name' => 'Es Kopi Susu Gula Aren',
                'category' => 'Minuman',
                'category_badge' => 'Minuman Signature',
                'description' => 'Double shot espresso arabika house blend dengan susu segar creamy dan sirup gula aren organik.',
                'cook_time' => '5 menit',
                'portion' => '1 Gelas (350 ml)',
                'weekly_sales' => '168 gelas / minggu',
                'hpp' => 8070,
                'price' => 25000,
                'theme_bg' => '#4A2C1D',
                'theme_accent' => '#B45309',
                'ai_suggestions' => [
                    [
                        'type' => 'promo',
                        'title' => 'Bundling Sarapan Pagi 08.00–11.00',
                        'description' => 'Pasangkan dengan Matcha Tiramisu atau Croissant untuk naikkan AOV +24%.',
                        'button_label' => 'Aktifkan Promo',
                        'button_style' => 'solid',
                    ],
                ],
                'ingredients' => [
                    ['name' => 'Biji Kopi Arabika House Blend', 'amount' => '18 gr', 'cost' => 3600],
                    ['name' => 'Susu Segar Full Cream', 'amount' => '150 ml', 'cost' => 2700],
                    ['name' => 'Sirup Gula Aren Organik', 'amount' => '30 ml', 'cost' => 1200],
                    ['name' => 'Es Batu Kristal & Cup 14oz', 'amount' => '1 set', 'cost' => 570],
                ],
                'steps' => [
                    'Tuang 30 ml sirup gula aren organik ke dasar gelas saji.',
                    'Tambahkan es batu kristal hingga ¾ tinggi gelas, lalu tuang 150 ml susu segar dingin.',
                    'Ekstrak double shot espresso (36 ml) dan tuang perlahan di atas susu untuk efek layer.',
                ],
            ],
            [
                'id' => 'salmon-mentai-rice-bowl',
                'name' => 'Salmon Mentai Rice Bowl',
                'category' => 'Makanan',
                'category_badge' => 'Makanan Utama',
                'description' => 'Nasi Jepang hangat dengan potongan fillet salmon panggang dan saus mentai gurih yang di-torch.',
                'cook_time' => '18 menit',
                'portion' => '1 Mangkuk (310 gr)',
                'weekly_sales' => '54 porsi / minggu',
                'hpp' => 40200,
                'price' => 72000,
                'theme_bg' => '#9A3412',
                'theme_accent' => '#F97316',
                'ai_suggestions' => [
                    [
                        'type' => 'ingredient',
                        'title' => 'Penyesuaian Harga Jual Disarankan',
                        'description' => 'Harga salmon naik 14%. Naikkan harga ke Rp 78.000 untuk jaga margin di 48,5%.',
                        'button_label' => 'Naikkan Harga',
                        'button_style' => 'solid',
                    ],
                ],
                'ingredients' => [
                    ['name' => 'Fillet Salmon Norwegia', 'amount' => '110 gr', 'cost' => 26400],
                    ['name' => 'Nasi Jepang (Japonica)', 'amount' => '150 gr', 'cost' => 4200],
                    ['name' => 'Saus Mentai & Tobiko', 'amount' => '35 gr', 'cost' => 6800],
                    ['name' => 'Nori Panggang & Minyak Wijen', 'amount' => '15 gr', 'cost' => 2800],
                ],
                'steps' => [
                    'Siapkan nasi japonica hangat di dalam mangkuk, campur sedikit minyak wijen dan taburan nori.',
                    'Panggang fillet salmon di pan anti lengket hingga matang merata dan bagian luar sedikit garing.',
                    'Tata salmon di atas nasi, lapisi dengan saus mentai, lalu torch hingga kecokelatan dan beri tobiko.',
                ],
            ],
            [
                'id' => 'artisanal-matcha-tiramisu',
                'name' => 'Artisanal Matcha Tiramisu',
                'category' => 'Dessert',
                'category_badge' => 'Dessert',
                'description' => 'Lapisan ladyfinger celup matcha Uji dengan krim mascarpone lembut dan taburan bubuk matcha premium.',
                'cook_time' => '20 menit',
                'portion' => '1 Potong (160 gr)',
                'weekly_sales' => '38 porsi / minggu',
                'hpp' => 18140,
                'price' => 42000,
                'theme_bg' => '#166534',
                'theme_accent' => '#4ADE80',
                'ai_suggestions' => [
                    [
                        'type' => 'ingredient',
                        'title' => 'Perhatian Kedaluwarsa Mascarpone',
                        'description' => 'Stok Keju Mascarpone tersisa 1,8 kg (kedaluwarsa 4 hari). Prioritaskan promo dessert.',
                        'button_label' => 'Buat Promo',
                        'button_style' => 'outline',
                    ],
                ],
                'ingredients' => [
                    ['name' => 'Keju Mascarpone', 'amount' => '75 gr', 'cost' => 9750],
                    ['name' => 'Bubuk Matcha Uji Grade A', 'amount' => '8 gr', 'cost' => 4200],
                    ['name' => 'Biskuit Ladyfinger & Krim Kocok', 'amount' => '65 gr', 'cost' => 3490],
                    ['name' => 'Gula Halus & Ekstrak Vanila', 'amount' => '12 gr', 'cost' => 700],
                ],
                'steps' => [
                    'Kocok keju mascarpone bersama krim kocok dingin dan gula halus hingga lembut dan mengembang.',
                    'Celupkan biskuit ladyfinger secara singkat ke dalam seduhan matcha hangat, lalu susun di loyang.',
                    'Lapisi dengan krim mascarpone secara bergantian, dinginkan minimal 4 jam, dan taburi bubuk matcha sebelum disajikan.',
                ],
            ],
        ];

        $categories = [
            ['key' => 'Semua', 'label' => 'Semua (' . count($recipes) . ')'],
            ['key' => 'Makanan', 'label' => 'Makanan'],
            ['key' => 'Minuman', 'label' => 'Minuman'],
            ['key' => 'Dessert', 'label' => 'Dessert'],
        ];

        return view('recipes.index', compact('recipes', 'categories'));
    }
}
