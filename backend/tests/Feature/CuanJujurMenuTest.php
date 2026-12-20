<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CuanJujurSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CuanJujurMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CuanJujurSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    public function test_halaman_menampilkan_form_tambah_menu_sendiri(): void
    {
        $this->get('/cuanjujur')
            ->assertStatus(200)
            ->assertSee('Tambah menu sendiri')
            ->assertSee('cuanjujur/menus')
            ->assertSee('Ayam 120 gram')
            ->assertSee('Kemasan: Rp1.000')
            ->assertSee('Target: 30%');
    }

    public function test_tambah_menu_sendiri_menyimpan_menu_dan_resep(): void
    {
        $ayamId = (int) DB::table('cj_ingredients')->where('name', 'Ayam')->value('id');
        $berasId = (int) DB::table('cj_ingredients')->where('name', 'Beras')->value('id');

        $res = $this->from('/cuanjujur')->post('/cuanjujur/menus', [
            'name' => 'Ayam Bakar',
            'price' => 22000,
            'packaging' => 1500,
            'target_margin_percent' => 30,
            'instructions' => "1. Ungkep ayam dengan bumbu.\n2. Bakar hingga matang.",
            'items' => [
                ['ingredient_id' => $ayamId, 'qty' => 150],
                ['ingredient_id' => $berasId, 'qty' => 100],
            ],
        ]);

        $res->assertRedirect('/cuanjujur')
            ->assertSessionHas('msg', 'Menu "Ayam Bakar" berhasil ditambahkan.');

        $menu = DB::table('cj_menus')->where('name', 'Ayam Bakar')->first();
        $this->assertNotNull($menu);
        $this->assertSame(22000, (int) $menu->price);
        $this->assertSame(1500, (int) $menu->packaging);
        $this->assertEquals(0.30, (float) $menu->target_margin);

        $this->assertDatabaseHas('cj_recipe_items', [
            'menu_id' => $menu->id,
            'ingredient_id' => $ayamId,
            'qty' => 150,
        ]);
        $this->assertDatabaseHas('cj_recipe_items', [
            'menu_id' => $menu->id,
            'ingredient_id' => $berasId,
            'qty' => 100,
        ]);

        // Cost = 1500 + (150 * 38) + (100 * 14) = 1500 + 5700 + 1400 = 8600
        $this->get('/cuanjujur')
            ->assertSee('Ayam Bakar')
            ->assertSee('Rp8.600')
            ->assertSee('Cara membuat')
            ->assertSee('Ungkep ayam dengan bumbu')
            ->assertSee('Resep: Ayam Bakar');
    }

    public function test_tambah_menu_dari_rekomendasi_chat_membuat_bahan_baru_dan_menu(): void
    {
        $berasId = (int) DB::table('cj_ingredients')->where('name', 'Beras')->value('id');
        $payload = json_encode([
            'name' => 'Nasi Telur Balado',
            'price' => 15000,
            'packaging' => 1000,
            'target_margin_percent' => 30,
            'instructions' => '1. Goreng telur. 2. Tumis sambal balado.',
            'image_url' => 'https://example.com/nasi-telur.jpg',
            'items' => [
                ['ingredient_id' => $berasId, 'name' => 'Beras', 'unit' => 'gram', 'unit_price' => 14, 'qty' => 100],
                ['name' => 'Telur ayam', 'unit' => 'butir', 'unit_price' => 2000, 'qty' => 1],
            ],
        ]);

        $this->from('/cuanjujur')
            ->post('/cuanjujur/menus/from-suggestion', ['recipe_json' => $payload])
            ->assertRedirect('/cuanjujur')
            ->assertSessionHas('msg', 'Menu "Nasi Telur Balado" berhasil ditambahkan.');

        $this->assertDatabaseHas('cj_ingredients', ['name' => 'Telur ayam', 'unit' => 'butir']);
        $this->assertDatabaseHas('cj_menus', [
            'name' => 'Nasi Telur Balado',
            'instructions' => '1. Goreng telur. 2. Tumis sambal balado.',
            'image_url' => 'https://example.com/nasi-telur.jpg',
        ]);
    }

    public function test_validasi_tambah_menu_menolak_input_tidak_valid(): void
    {
        $ayamId = (int) DB::table('cj_ingredients')->where('name', 'Ayam')->value('id');

        $this->from('/cuanjujur')
            ->post('/cuanjujur/menus', [
                'name' => '',
                'price' => 0,
                'items' => [
                    ['ingredient_id' => $ayamId, 'qty' => 100],
                    ['ingredient_id' => $ayamId, 'qty' => 50],
                ],
            ])
            ->assertSessionHasErrors(['name', 'price', 'items.0.ingredient_id', 'items.1.ingredient_id']);
    }

    public function test_tambah_menu_dengan_upload_foto_dan_edit_hapus_foto(): void
    {
        Storage::fake('public');
        $ayamId = (int) DB::table('cj_ingredients')->where('name', 'Ayam')->value('id');

        $this->from('/cuanjujur')->post('/cuanjujur/menus', [
            'name' => 'Ayam Crispy',
            'price' => 20000,
            'image_file' => UploadedFile::fake()->image('crispy.jpg'),
            'items' => [
                ['ingredient_id' => $ayamId, 'qty' => 120],
            ],
        ])->assertRedirect('/cuanjujur');

        $menu = DB::table('cj_menus')->where('name', 'Ayam Crispy')->first();
        $this->assertNotNull($menu->image_url);
        $this->assertStringStartsWith('/storage/menus/', $menu->image_url);
        $oldPath = substr($menu->image_url, strlen('/storage/'));
        Storage::disk('public')->assertExists($oldPath);

        // Edit foto dengan URL baru
        $this->from('/cuanjujur')->post("/cuanjujur/menus/{$menu->id}/photo", [
            'image_url' => 'https://example.com/ayam-crispy-baru.jpg',
        ])->assertRedirect('/cuanjujur')
            ->assertSessionHas('msg', 'Foto menu "Ayam Crispy" berhasil diperbarui.');

        $this->assertDatabaseHas('cj_menus', [
            'id' => $menu->id,
            'image_url' => 'https://example.com/ayam-crispy-baru.jpg',
        ]);

        // Hapus foto
        $this->from('/cuanjujur')->post("/cuanjujur/menus/{$menu->id}/photo", [
            'remove_photo' => 1,
        ])->assertRedirect('/cuanjujur');

        $this->assertNull(DB::table('cj_menus')->where('id', $menu->id)->value('image_url'));
    }

    public function test_halaman_menampilkan_ux_dashboard_dan_navigasi_layar(): void
    {
        $this->get('/cuanjujur')
            ->assertStatus(200)
            ->assertSee('Dashboard Ringkasan')
            ->assertSee('Menu Aman')
            ->assertSee('Rata-rata Margin')
            ->assertSee('data-tab-btn="dashboard"', false)
            ->assertSee('data-tab-btn="menu"', false)
            ->assertSee('data-tab-btn="bahan"', false)
            ->assertSee('data-tab-btn="chat"', false)
            ->assertSee('data-tab-btn="usulan"', false)
            ->assertSee('Margin Aktual vs Target (%)');
    }

    public function test_tambah_menu_isi_bahan_sendiri_dengan_merek_dan_cegah_menu_ganda(): void
    {
        $this->from('/cuanjujur')->post('/cuanjujur/menus', [
            'name' => 'Nasi Kecap Telur',
            'price' => 16000,
            'packaging' => 1000,
            'items' => [
                ['name' => 'Beras', 'brand' => 'Pandan Wangi', 'qty' => 120, 'unit' => 'gram', 'unit_price' => 16],
                ['name' => 'Kecap Manis', 'brand' => 'Bango', 'qty' => 15, 'unit' => 'ml', 'unit_price' => 45],
                ['name' => 'Garam', 'brand' => '', 'qty' => 2, 'unit' => 'gram', 'unit_price' => 5],
            ],
        ])->assertRedirect('/cuanjujur')
            ->assertSessionHas('msg', 'Menu "Nasi Kecap Telur" berhasil ditambahkan.');

        $this->assertDatabaseHas('cj_ingredients', ['name' => 'Kecap Manis', 'brand' => 'Bango']);
        $this->assertDatabaseHas('cj_ingredients', ['name' => 'Garam', 'brand' => null]);

        // Menu ganda (case-insensitive) ditolak
        $this->from('/cuanjujur')->post('/cuanjujur/menus', [
            'name' => 'nasi kecap telur',
            'price' => 17000,
            'items' => [
                ['name' => 'Beras', 'qty' => 100, 'unit' => 'gram', 'unit_price' => 15],
            ],
        ])->assertSessionHasErrors('name');
    }

    public function test_edit_menu_manual_dan_hapus_menu(): void
    {
        $menuId = (int) DB::table('cj_menus')->where('name', 'Ayam geprek')->value('id');

        $this->from('/cuanjujur')->post("/cuanjujur/menus/{$menuId}", [
            'name' => 'Ayam Geprek Jumbo',
            'price' => 23000,
            'packaging' => 1500,
            'target_margin_percent' => 35,
            'instructions' => '1. Goreng ayam krispi. 2. Geprek dengan sambal.',
            'items' => [
                ['name' => 'Ayam', 'brand' => 'Fiesta', 'qty' => 150, 'unit' => 'gram', 'unit_price' => 40],
                ['name' => 'Beras', 'brand' => '', 'qty' => 120, 'unit' => 'gram', 'unit_price' => 14],
            ],
        ])->assertRedirect('/cuanjujur')
            ->assertSessionHas('msg', 'Menu "Ayam Geprek Jumbo" berhasil diperbarui.');

        $this->assertDatabaseHas('cj_menus', [
            'id' => $menuId,
            'name' => 'Ayam Geprek Jumbo',
            'price' => 23000,
            'instructions' => '1. Goreng ayam krispi. 2. Geprek dengan sambal.',
        ]);

        $this->from('/cuanjujur')->post("/cuanjujur/menus/{$menuId}/delete")
            ->assertRedirect('/cuanjujur');

        $this->assertDatabaseMissing('cj_menus', ['id' => $menuId]);
    }
}
