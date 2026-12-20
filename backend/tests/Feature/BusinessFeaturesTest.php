<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CuanJujurSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BusinessFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CuanJujurSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    public function test_catat_kas_dan_tampil_di_halaman(): void
    {
        $this->from('/cuanjujur')->post('/cuanjujur/cash', [
            'opening_balance' => 1000000,
            'tx_date' => '2026-12-15',
            'type' => 'in',
            'category' => 'penjualan',
            'amount' => 500000,
            'note' => 'Penjualan harian',
        ])->assertRedirect('/cuanjujur');

        $this->assertDatabaseHas('cj_cash_transactions', [
            'type' => 'in',
            'category' => 'penjualan',
            'amount' => 500000,
        ]);

        $this->get('/cuanjujur')
            ->assertSee('Arus Kas')
            ->assertSee('step="any" min="1" name="amount"', false)
            ->assertSee('Penjualan harian');
    }

    public function test_simulasi_bahan_baku_menampilkan_peringkat(): void
    {
        $this->from('/cuanjujur')->post('/cuanjujur/simulate', [
            'w_cost' => 50,
            'w_quality' => 50,
            'slots' => [
                [
                    'name' => 'Beras',
                    'weight' => 1.5,
                    'options' => [
                        ['label' => 'Medium', 'qty' => 0.15, 'unit_price' => 13000, 'waste_rate_percent' => 3, 'quality' => 7],
                        ['label' => 'Premium', 'qty' => 0.15, 'unit_price' => 16000, 'waste_rate_percent' => 2, 'quality' => 9],
                    ],
                ],
            ],
        ])->assertRedirect('/cuanjujur')
            ->assertSessionHas('cj_sim_results');

        $this->get('/cuanjujur')->assertSee('Rekomendasi Terbaik');
    }

    public function test_buat_bundle_dua_menu(): void
    {
        $menuA = (int) DB::table('cj_menus')->where('name', 'Ayam geprek')->value('id');
        $menuB = DB::table('cj_menus')->insertGetId([
            'name' => 'Es Teh',
            'price' => 5000,
            'packaging' => 500,
            'target_margin' => 0.30,
        ]);

        $this->from('/cuanjujur')->post('/cuanjujur/bundles', [
            'menu_a_id' => $menuA,
            'menu_b_id' => $menuB,
            'min_margin_percent' => 30,
            'desired_discount_percent' => 10,
            'shared_orders' => 15,
        ])->assertRedirect('/cuanjujur');

        $this->assertDatabaseHas('cj_bundles', [
            'menu_a_id' => $menuA,
            'menu_b_id' => $menuB,
        ]);
        $this->get('/cuanjujur')->assertSee('Ayam geprek + Es Teh');
    }

    public function test_simulasi_ai_cari_merek_murah_berrating_bagus_untuk_menu_terpilih(): void
    {
        config(['cuanjujur.key' => 'test-key', 'cuanjujur.model' => 'gemini-test']);
        $menuId = (int) DB::table('cj_menus')->where('name', 'Ayam geprek')->value('id');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'run_brand_simulation',
                                    'args' => [
                                        'slots' => [
                                            [
                                                'name' => 'Minyak',
                                                'weight' => 1.0,
                                                'options' => [
                                                    ['label' => 'Minyak (Saat ini)', 'qty' => 30, 'unit_price' => 18, 'waste_rate_percent' => 0, 'quality' => 7],
                                                    ['label' => 'Minyak (Sania)', 'qty' => 30, 'unit_price' => 15, 'waste_rate_percent' => 0, 'quality' => 8.5],
                                                ],
                                            ],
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
                            'parts' => [['text' => 'Minyak Sania lebih hemat Rp3/ml dengan rating kualitas 8.5/10.']],
                        ],
                    ]],
                ]),
        ]);

        $this->from('/cuanjujur')->post('/cuanjujur/simulate/ai', [
            'menu_id' => $menuId,
            'prompt' => 'Carikan merek minyak lebih hemat tapi rating tetap bagus',
        ])->assertRedirect('/cuanjujur')
            ->assertSessionHas('cj_sim_results')
            ->assertSessionHas('cj_sim_menu_id', $menuId);

        $this->assertDatabaseHas('cj_agent_logs', ['tool' => 'run_brand_simulation']);
        $this->get('/cuanjujur')
            ->assertSee('Minyak (Sania)')
            ->assertSee('Rekomendasi Terbaik')
            ->assertSee('Minyak Sania lebih hemat Rp3/ml');
    }

    public function test_pos_catat_penjualan_masuk_kas_auto_bundle_dan_void(): void
    {
        $menuA = (int) DB::table('cj_menus')->where('name', 'Ayam geprek')->value('id');
        $menuB = DB::table('cj_menus')->insertGetId([
            'name' => 'Es Teh Manis',
            'price' => 5000,
            'packaging' => 500,
            'target_margin' => 0.30,
        ]);

        $this->from('/cuanjujur')->post('/cuanjujur/sales', [
            'sale_date' => '2026-12-20',
            'payment_method' => 'cash',
            'discount' => 1000,
            'paid_amount' => 25000,
            'items' => [
                ['menu_id' => $menuA, 'qty' => 1],
                ['menu_id' => $menuB, 'qty' => 1],
            ],
        ])->assertRedirect('/cuanjujur');

        $sale = DB::table('cj_sales')->latest('id')->first();
        $this->assertNotNull($sale);
        $this->assertSame(22000.0, (float) $sale->grand_total);
        $this->assertSame(3000.0, (float) $sale->change_amount);
        $this->assertDatabaseHas('cj_cash_transactions', [
            'sale_id' => $sale->id,
            'category' => 'penjualan',
            'amount' => 22000,
            'status' => 'posted',
        ]);

        // Auto bundle rekomendasi dari nota penjualan tampil di halaman
        $this->get('/cuanjujur')
            ->assertSee('Rekomendasi Bundle Otomatis')
            ->assertSee('Ayam geprek + Es Teh Manis');

        // Void penjualan ikut menandai kas void
        $this->from('/cuanjujur')->post("/cuanjujur/sales/{$sale->id}/void")
            ->assertRedirect('/cuanjujur');

        $this->assertDatabaseHas('cj_sales', ['id' => $sale->id, 'status' => 'void']);
        $this->assertDatabaseHas('cj_cash_transactions', ['sale_id' => $sale->id, 'status' => 'void']);
    }

    public function test_belanja_bahan_update_harga_target_laba_dan_ekspor_csv(): void
    {
        $berasId = (int) DB::table('cj_ingredients')->where('name', 'Beras')->value('id');

        $this->from('/cuanjujur')->post('/cuanjujur/cash', [
            'tx_date' => '2026-12-20',
            'type' => 'out',
            'category' => 'belanja_bahan',
            'amount' => 160000,
            'ingredient_id' => $berasId,
            'new_unit_price' => 16,
        ])->assertRedirect('/cuanjujur');

        $this->assertDatabaseHas('cj_ingredients', ['id' => $berasId, 'unit_price' => 16]);
        $this->assertDatabaseHas('cj_price_history', ['ingredient_id' => $berasId, 'new_price' => 16]);

        $txId = (int) DB::table('cj_cash_transactions')->latest('id')->value('id');
        $this->from('/cuanjujur')->post("/cuanjujur/cash/{$txId}/void")->assertRedirect('/cuanjujur');
        $this->assertDatabaseHas('cj_cash_transactions', ['id' => $txId, 'status' => 'void']);

        $this->from('/cuanjujur')->post('/cuanjujur/profit-target', [
            'period' => date('Y-m'),
            'target_profit' => 5000000,
        ])->assertRedirect('/cuanjujur');

        $this->assertDatabaseHas('cj_profit_targets', ['period' => date('Y-m'), 'target_profit' => 5000000]);

        $csvMenu = $this->get('/cuanjujur/export/menus');
        $csvMenu->assertStatus(200);
        $this->assertStringContainsString('Ayam geprek', $csvMenu->streamedContent());

        $csvCash = $this->get('/cuanjujur/export/cash');
        $csvCash->assertStatus(200);
        $this->assertStringContainsString('belanja_bahan', $csvCash->streamedContent());
    }
}
