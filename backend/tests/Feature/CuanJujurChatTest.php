<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CuanJujurSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CuanJujurChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CuanJujurSeeder::class);
        $this->actingAs(User::factory()->create());
        config(['cuanjujur.key' => 'test-key', 'cuanjujur.model' => 'gemini-test']);
    }

    public function test_halaman_cuanjujur_menampilkan_input_chat(): void
    {
        $res = $this->get('/cuanjujur');

        $res->assertStatus(200)
            ->assertSee('Chat asisten resep')
            ->assertSee('name="message"', false)
            ->assertSee('name="menu_id"', false)
            ->assertSee('Resep: Ayam geprek');
    }

    public function test_chat_normal_rekomendasi_resep_tersimpan_di_sesi(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'role' => 'model',
                        'parts' => [['text' => 'Rekomendasi menu baru: Nasi Ayam Krispi Sambal Keriting dengan perkiraan modal Rp7.500.']],
                    ],
                ]],
            ]),
        ]);

        $res = $this->from('/cuanjujur')->post('/cuanjujur/chat', [
            'message' => 'Carikan rekomendasi resep menu baru dari bahan yang ada',
        ]);

        $res->assertRedirect('/cuanjujur');
        $this->get('/cuanjujur')
            ->assertSee('Carikan rekomendasi resep menu baru dari bahan yang ada')
            ->assertSee('Nasi Ayam Krispi Sambal Keriting');
    }

    public function test_chat_tanya_bahan_pengganti_resep_memanggil_tool_get_recipe(): void
    {
        $menuId = (int) DB::table('cj_menus')->where('name', 'Ayam geprek')->value('id');

        Http::fake([
            'https://commons.wikimedia.org/*' => Http::response([
                'query' => [
                    'pages' => [
                        '0' => ['title' => 'File:Laporan Isu Hoaks Bulanan.jpg', 'imageinfo' => [['thumburl' => 'https://cdn.example.com/hoaks.jpg']]],
                        '1' => ['title' => 'File:Ayam Suwir Pedas.jpg', 'imageinfo' => [['thumburl' => 'https://cdn.example.com/ayam-suwir-1.jpg']]],
                        '2' => ['title' => 'File:Ayam Suwir Bali.jpg', 'imageinfo' => [['thumburl' => 'https://cdn.example.com/ayam-suwir-2.jpg']]],
                    ],
                ],
            ]),
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'get_recipe',
                                    'args' => ['menu_id' => $menuId],
                                ],
                            ]],
                        ],
                    ]],
                ])
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [['text' => 'Di resep Ayam geprek, Cabai rawit bisa diganti dengan Cabai keriting (alternatif resmi).']],
                        ],
                    ]],
                ]),
        ]);

        $res = $this->from('/cuanjujur')->post('/cuanjujur/chat', [
            'menu_id' => $menuId,
            'message' => 'Di resep ini apa bahan yang bisa diganti?',
        ]);

        $res->assertRedirect('/cuanjujur');

        Http::assertSentCount(2);
        Http::assertSent(function (Request $req) {
            $contents = $req['contents'] ?? [];
            if (count($contents) < 3) {
                return true;
            }
            $toolReply = $contents[2]['parts'][0]['functionResponse']['response'] ?? [];
            return ($toolReply['name'] ?? null) === 'Ayam geprek'
                && !empty($toolReply['items'])
                && data_get($toolReply, 'approved_alternatives.0.to_name') === 'Cabai keriting';
        });

        $this->assertDatabaseHas('cj_agent_logs', ['tool' => 'get_recipe']);
        $this->get('/cuanjujur')
            ->assertSee('Ayam geprek')
            ->assertSee('Cabai rawit bisa diganti dengan Cabai keriting');
    }

    public function test_bersihkan_riwayat_chat(): void
    {
        $this->withSession([
            'cj_chat' => [['role' => 'user', 'text' => 'Halo']],
            'cj_chat_menu_id' => 1,
        ])->post('/cuanjujur/chat/clear')
            ->assertRedirect();

        $this->assertNull(session('cj_chat'));
        $this->assertNull(session('cj_chat_menu_id'));
    }

    public function test_validasi_pesan_chat_kosong_ditolak(): void
    {
        $this->from('/cuanjujur')
            ->post('/cuanjujur/chat', ['message' => ''])
            ->assertSessionHasErrors('message');
    }

    public function test_chat_otomatis_fallback_ke_model_lain_saat_503(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-test:generateContent' => Http::response(
                ['error' => ['code' => 503, 'message' => 'High demand']],
                503
            ),
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-lite-latest:generateContent' => Http::response([
                'candidates' => [[
                    'content' => [
                        'role' => 'model',
                        'parts' => [['text' => 'Berhasil lewat model cadangan!']],
                    ],
                ]],
            ]),
        ]);

        $this->from('/cuanjujur')
            ->post('/cuanjujur/chat', ['message' => 'Halo'])
            ->assertRedirect('/cuanjujur');

        $this->get('/cuanjujur')->assertSee('Berhasil lewat model cadangan!');
    }

    public function test_chat_menampilkan_pesan_jelas_saat_semua_model_503(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(
                ['error' => ['code' => 503, 'message' => 'High demand']],
                503
            ),
        ]);

        $this->from('/cuanjujur')
            ->post('/cuanjujur/chat', ['message' => 'Halo'])
            ->assertRedirect('/cuanjujur')
            ->assertSessionHas('msg', 'Chat gagal diproses: server model Gemini sedang penuh (503). Coba lagi beberapa saat.');
    }

    public function test_chat_grafik_memanggil_render_chart_dan_merender_data_di_halaman(): void
    {
        Http::fake([
            'https://commons.wikimedia.org/*' => Http::response([
                'query' => [
                    'pages' => [
                        '0' => ['title' => 'File:Laporan Isu Hoaks Bulanan.jpg', 'imageinfo' => [['thumburl' => 'https://cdn.example.com/hoaks.jpg']]],
                        '1' => ['title' => 'File:Ayam Suwir Pedas.jpg', 'imageinfo' => [['thumburl' => 'https://cdn.example.com/ayam-suwir-1.jpg']]],
                        '2' => ['title' => 'File:Ayam Suwir Bali.jpg', 'imageinfo' => [['thumburl' => 'https://cdn.example.com/ayam-suwir-2.jpg']]],
                    ],
                ],
            ]),
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'render_chart',
                                    'args' => [
                                        'title' => 'Perbandingan Margin Menu',
                                        'type' => 'bar',
                                        'labels' => ['Ayam geprek', 'Ayam Bakar'],
                                        'values' => [25.5, 40.9],
                                        'unit' => '%',
                                    ],
                                ],
                            ]],
                        ],
                    ]],
                ])
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [['text' => 'Berikut grafik margin menu saat ini.']],
                        ],
                    ]],
                ]),
        ]);

        $this->from('/cuanjujur')
            ->post('/cuanjujur/chat', ['message' => 'Buatkan grafik margin semua menu'])
            ->assertRedirect('/cuanjujur');

        $this->assertDatabaseHas('cj_agent_logs', ['tool' => 'render_chart']);
        $this->get('/cuanjujur')
            ->assertSee('Berikut grafik margin menu saat ini.')
            ->assertSee('cj-chart', false)
            ->assertSee('Perbandingan Margin Menu');
    }

    public function test_chat_grafik_multi_seri_menyimpan_series_di_sesi(): void
    {
        Http::fake([
            'https://commons.wikimedia.org/*' => Http::response([
                'query' => [
                    'pages' => [
                        '0' => ['title' => 'File:Laporan Isu Hoaks Bulanan.jpg', 'imageinfo' => [['thumburl' => 'https://cdn.example.com/hoaks.jpg']]],
                        '1' => ['title' => 'File:Ayam Suwir Pedas.jpg', 'imageinfo' => [['thumburl' => 'https://cdn.example.com/ayam-suwir-1.jpg']]],
                        '2' => ['title' => 'File:Ayam Suwir Bali.jpg', 'imageinfo' => [['thumburl' => 'https://cdn.example.com/ayam-suwir-2.jpg']]],
                    ],
                ],
            ]),
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'render_chart',
                                    'args' => [
                                        'title' => 'Harga vs Modal',
                                        'type' => 'bar',
                                        'labels' => ['Ayam geprek', 'Ayam Bakar'],
                                        'series' => [
                                            ['name' => 'Harga', 'values' => [18000, 22000]],
                                            ['name' => 'Modal', 'values' => [8480, 8600]],
                                        ],
                                        'unit' => 'Rp',
                                    ],
                                ],
                            ]],
                        ],
                    ]],
                ])
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [['text' => 'Ini perbandingan harga jual dan modal tiap menu.']],
                        ],
                    ]],
                ]),
        ]);

        $this->from('/cuanjujur')
            ->post('/cuanjujur/chat', ['message' => 'Bandingkan harga dan modal menu dalam grafik batang'])
            ->assertRedirect('/cuanjujur');

        $history = session('cj_chat');
        $chart = $history[1]['charts'][0] ?? [];
        $this->assertCount(2, $chart['series'] ?? []);
        $this->assertSame('Harga', $chart['series'][0]['name'] ?? null);
        $this->assertSame('Modal', $chart['series'][1]['name'] ?? null);
    }

    public function test_chat_preload_konteks_resep_dan_ringkasan_menu_hemat_roundtrip(): void
    {
        $menuId = (int) DB::table('cj_menus')->where('name', 'Ayam geprek')->value('id');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'role' => 'model',
                        'parts' => [['text' => 'Cabai rawit bisa diganti Cabai keriting.']],
                    ],
                ]],
            ]),
        ]);

        $this->from('/cuanjujur')->post('/cuanjujur/chat', [
            'menu_id' => $menuId,
            'message' => 'Apa bahan yang bisa diganti?',
        ])->assertRedirect('/cuanjujur');

        Http::assertSentCount(1);
        Http::assertSent(function (Request $req) use ($menuId) {
            $text = $req['contents'][0]['parts'][0]['text'] ?? '';
            return str_contains($text, "[Konteks menu_id:{$menuId}] Ayam geprek | harga:18000")
                && str_contains($text, 'bahan:')
                && str_contains($text, 'pengganti resmi: Cabai rawit->');
        });
    }

    public function test_chat_rekomendasi_resep_menampilkan_gambar_cara_membuat_dan_tombol_tambah(): void
    {
        $ayamId = (int) DB::table('cj_ingredients')->where('name', 'Ayam')->value('id');

        Http::fake([
            'https://commons.wikimedia.org/*' => Http::response([
                'query' => [
                    'pages' => [
                        '0' => ['title' => 'File:Laporan Isu Hoaks Bulanan.jpg', 'imageinfo' => [['thumburl' => 'https://cdn.example.com/hoaks.jpg']]],
                        '1' => ['title' => 'File:Ayam Suwir Pedas.jpg', 'imageinfo' => [['thumburl' => 'https://cdn.example.com/ayam-suwir-1.jpg']]],
                        '2' => ['title' => 'File:Ayam Suwir Bali.jpg', 'imageinfo' => [['thumburl' => 'https://cdn.example.com/ayam-suwir-2.jpg']]],
                    ],
                ],
            ]),
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'suggest_recipe',
                                    'args' => [
                                        'name' => 'Ayam Suwir Pedas',
                                        'price' => 20000,
                                        'packaging' => 1000,
                                        'instructions' => "1. Rebus lalu suwir ayam.\n2. Tumis dengan sambal.",
                                        'image_query' => 'ayam suwir pedas',
                                        'items' => [
                                            ['ingredient_id' => $ayamId, 'name' => 'Ayam', 'qty' => 120],
                                        ],
                                    ],
                                ],
                            ]],
                        ],
                    ]],
                ])
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [['text' => 'Ini rekomendasi resep Ayam Suwir Pedas untuk menu baru.']],
                        ],
                    ]],
                ]),
        ]);

        $this->from('/cuanjujur')
            ->post('/cuanjujur/chat', ['message' => 'Carikan resep menu baru'])
            ->assertRedirect('/cuanjujur');

        $this->assertDatabaseHas('cj_agent_logs', ['tool' => 'suggest_recipe']);
        $history = session('cj_chat');
        $batch = $history[1]['recipes'][0]['batch_estimate'] ?? [];
        $this->assertSame(10, $batch['portions'] ?? null);
        // 120g * 10 = 1200g -> 1.2 kg
        $this->assertSame('1.2 kg', $batch['items'][0]['display'] ?? null);
        $this->assertGreaterThan(0, $batch['net_profit'] ?? 0);
        $this->assertNotNull($batch['break_even_portions'] ?? null);

        $this->get('/cuanjujur')
            ->assertSee('cj-recipe-gallery', false)
            ->assertSee('cj-recipe-img', false)
            ->assertSee('Estimasi Belanja')
            ->assertSee('1.2 kg')
            ->assertSee('Antisipasi balik modal:')
            ->assertSee('https://cdn.example.com/ayam-suwir-1.jpg')
            ->assertSee('https://cdn.example.com/ayam-suwir-2.jpg')
            ->assertDontSee('https://cdn.example.com/hoaks.jpg')
            ->assertSee('Cari foto di Google Gambar')
            ->assertSee('Ayam Suwir Pedas')
            ->assertSee('Rebus lalu suwir ayam')
            ->assertSee('+ Tambahkan ke Menu');
    }

    public function test_chat_bisa_meminta_langsung_tambahkan_menu(): void
    {
        $ayamId = (int) DB::table('cj_ingredients')->where('name', 'Ayam')->value('id');

        Http::fake([
            'https://commons.wikimedia.org/*' => Http::response([
                'query' => [
                    'pages' => [
                        '0' => ['title' => 'File:Laporan Isu Hoaks Bulanan.jpg', 'imageinfo' => [['thumburl' => 'https://cdn.example.com/hoaks.jpg']]],
                        '1' => ['title' => 'File:Ayam Suwir Pedas.jpg', 'imageinfo' => [['thumburl' => 'https://cdn.example.com/ayam-suwir-1.jpg']]],
                        '2' => ['title' => 'File:Ayam Suwir Bali.jpg', 'imageinfo' => [['thumburl' => 'https://cdn.example.com/ayam-suwir-2.jpg']]],
                    ],
                ],
            ]),
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'add_menu',
                                    'args' => [
                                        'name' => 'Ayam Pop Mini',
                                        'price' => 19000,
                                        'packaging' => 1000,
                                        'instructions' => '1. Ungkep ayam dengan air kelapa. 2. Goreng sebentar.',
                                        'items' => [
                                            ['ingredient_id' => $ayamId, 'name' => 'Ayam', 'qty' => 120],
                                        ],
                                    ],
                                ],
                            ]],
                        ],
                    ]],
                ])
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [['text' => 'Menu Ayam Pop Mini sudah langsung ditambahkan.']],
                        ],
                    ]],
                ]),
        ]);

        $this->from('/cuanjujur')
            ->post('/cuanjujur/chat', ['message' => 'Tolong langsung tambahkan Ayam Pop Mini ke menu'])
            ->assertRedirect('/cuanjujur');

        $this->assertDatabaseHas('cj_agent_logs', ['tool' => 'add_menu']);
        $this->assertDatabaseHas('cj_menus', [
            'name' => 'Ayam Pop Mini',
            'price' => 19000,
            'instructions' => '1. Ungkep ayam dengan air kelapa. 2. Goreng sebentar.',
        ]);
    }

    public function test_suggest_recipe_menolak_resep_margin_rugi_atau_kemasan_aneh_dan_menerima_merek(): void
    {
        Http::fake([
            'https://commons.wikimedia.org/*' => Http::response(['query' => ['pages' => []]]),
            'https://api.openverse.org/*' => Http::response(['results' => []]),
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                // Percobaan 1: ada Mika Plastik 0.01 pcs -> harus ditolak
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'suggest_recipe',
                                    'args' => [
                                        'name' => 'Nasi Telur Ngawur',
                                        'price' => 15000,
                                        'instructions' => 'Goreng telur.',
                                        'image_query' => 'nasi telur',
                                        'items' => [
                                            ['name' => 'Mika Plastik', 'unit' => 'pcs', 'unit_price' => 1000, 'qty' => 0.01],
                                        ],
                                    ],
                                ],
                            ]],
                        ],
                    ]],
                ])
                // Percobaan 2: margin negatif -> harus ditolak
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'suggest_recipe',
                                    'args' => [
                                        'name' => 'Nasi Telur Rugi',
                                        'price' => 15000,
                                        'packaging' => 1500,
                                        'instructions' => 'Goreng telur.',
                                        'image_query' => 'nasi telur',
                                        'items' => [
                                            ['name' => 'Telur Ayam', 'unit' => 'butir', 'unit_price' => 2500, 'qty' => 5],
                                        ],
                                    ],
                                ],
                            ]],
                        ],
                    ]],
                ])
                // Percobaan 3: valid, realistis, ada merek opsional -> diterima
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'suggest_recipe',
                                    'args' => [
                                        'name' => 'Nasi Telur Kecap Spesial',
                                        'price' => 18000,
                                        'packaging' => 1000,
                                        'instructions' => '1. Goreng 2 telur. 2. Siram kecap.',
                                        'image_query' => 'nasi telur kecap',
                                        'items' => [
                                            ['name' => 'Telur Ayam', 'unit' => 'butir', 'unit_price' => 2200, 'qty' => 2],
                                            ['name' => 'Kecap Manis', 'brand' => 'Bango', 'unit' => 'ml', 'unit_price' => 40, 'qty' => 15],
                                            ['name' => 'Beras', 'unit' => 'gram', 'unit_price' => 14, 'qty' => 100],
                                        ],
                                    ],
                                ],
                            ]],
                        ],
                    ]],
                ])
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [['text' => 'Resep Nasi Telur Kecap Spesial sudah valid dengan margin sehat.']],
                        ],
                    ]],
                ]),
        ]);

        $this->from('/cuanjujur')
            ->post('/cuanjujur/chat', ['message' => 'Buatkan resep nasi telur'])
            ->assertRedirect('/cuanjujur');

        $history = session('cj_chat');
        $recipes = $history[1]['recipes'] ?? [];
        $this->assertCount(1, $recipes);
        $this->assertSame('Nasi Telur Kecap Spesial', $recipes[0]['name']);
        $this->assertGreaterThanOrEqual(0.30, $recipes[0]['estimated_margin']);
        $this->get('/cuanjujur')
            ->assertSee('Nasi Telur Kecap Spesial')
            ->assertSee('Kecap Manis (Bango) 15 ml');
    }

    public function test_suggest_recipe_menolak_takaran_nasi_1_gram_dan_bisa_cari_referensi(): void
    {
        Http::fake([
            'https://www.themealdb.com/*' => Http::response([
                'meals' => [[
                    'strMeal' => 'Nasi Goreng',
                    'strIngredient1' => 'Rice',
                    'strMeasure1' => '150g',
                    'strInstructions' => 'Fry rice with egg.',
                ]],
            ]),
            'https://commons.wikimedia.org/*' => Http::response(['query' => ['pages' => []]]),
            'https://api.openverse.org/*' => Http::response(['results' => []]),
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'search_recipe_reference',
                                    'args' => ['query' => 'nasi goreng'],
                                ],
                            ]],
                        ],
                    ]],
                ])
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'suggest_recipe',
                                    'args' => [
                                        'name' => 'Nasi Aneh',
                                        'price' => 25000,
                                        'instructions' => 'Masak nasi.',
                                        'image_query' => 'nasi goreng',
                                        'items' => [
                                            ['name' => 'Nasi Putih', 'unit' => 'gram', 'unit_price' => 15, 'qty' => 1],
                                        ],
                                    ],
                                ],
                            ]],
                        ],
                    ]],
                ])
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [['text' => 'Maaf, takaran nasi 1 gram ditolak sistem.']],
                        ],
                    ]],
                ]),
        ]);

        $this->from('/cuanjujur')
            ->post('/cuanjujur/chat', ['message' => 'Carikan resep nasi goreng terpercaya'])
            ->assertRedirect('/cuanjujur');

        $this->assertDatabaseHas('cj_agent_logs', ['tool' => 'search_recipe_reference']);
        $history = session('cj_chat');
        $this->assertEmpty($history[1]['recipes'] ?? []);
    }
}
