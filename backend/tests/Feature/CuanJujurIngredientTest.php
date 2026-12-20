<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CuanJujurSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CuanJujurIngredientTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CuanJujurSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    public function test_halaman_menampilkan_daftar_dan_form_tambah_bahan_dengan_merek(): void
    {
        $this->get('/cuanjujur')
            ->assertStatus(200)
            ->assertSee('Daftar bahan makanan')
            ->assertSee('Pengganti resmi')
            ->assertSee('Cabai keriting')
            ->assertSee('Tambah bahan makanan')
            ->assertSee('name="brand"', false)
            ->assertSee('cuanjujur/ingredients');
    }

    public function test_tambah_bahan_dengan_merek(): void
    {
        $this->from('/cuanjujur')->post('/cuanjujur/ingredients', [
            'name' => 'Minyak goreng',
            'brand' => 'Bimoli',
            'unit' => 'ml',
            'unit_price' => 20,
        ])->assertRedirect('/cuanjujur')
            ->assertSessionHas('msg', 'Bahan "Minyak goreng (Bimoli)" berhasil ditambahkan.');

        $this->assertDatabaseHas('cj_ingredients', [
            'name' => 'Minyak goreng',
            'brand' => 'Bimoli',
            'unit' => 'ml',
            'unit_price' => 20,
        ]);

        $this->get('/cuanjujur')
            ->assertSee('Minyak goreng')
            ->assertSee('Bimoli');
    }

    public function test_tambah_bahan_tanpa_merek_tersimpan_null(): void
    {
        $this->from('/cuanjujur')->post('/cuanjujur/ingredients', [
            'name' => 'Garam dapur',
            'brand' => '',
            'unit' => 'gram',
            'unit_price' => 5,
        ])->assertRedirect('/cuanjujur')
            ->assertSessionHas('msg', 'Bahan "Garam dapur" berhasil ditambahkan.');

        $row = DB::table('cj_ingredients')->where('name', 'Garam dapur')->first();
        $this->assertNotNull($row);
        $this->assertNull($row->brand);
    }

    public function test_validasi_tambah_bahan_menolak_input_kosong(): void
    {
        $this->from('/cuanjujur')->post('/cuanjujur/ingredients', [
            'name' => '',
            'brand' => '',
            'unit' => '',
            'unit_price' => 0,
        ])->assertSessionHasErrors(['name', 'unit', 'unit_price']);
    }

    public function test_ubah_dan_kosongkan_merek_bahan(): void
    {
        $minyakId = (int) DB::table('cj_ingredients')->where('name', 'Minyak')->value('id');

        $this->from('/cuanjujur')->post("/cuanjujur/ingredients/{$minyakId}/brand", [
            'brand' => 'Bimoli',
        ])->assertRedirect('/cuanjujur');

        $this->assertDatabaseHas('cj_ingredients', ['id' => $minyakId, 'brand' => 'Bimoli']);

        $this->from('/cuanjujur')->post("/cuanjujur/ingredients/{$minyakId}/brand", [
            'brand' => '',
        ])->assertRedirect('/cuanjujur');

        $this->assertNull(DB::table('cj_ingredients')->where('id', $minyakId)->value('brand'));
    }

    public function test_kelola_pengganti_resmi_dan_grafik_tren_harga_bahan(): void
    {
        $berasId = (int) DB::table('cj_ingredients')->where('name', 'Beras')->value('id');
        $minyakId = (int) DB::table('cj_ingredients')->where('name', 'Minyak')->value('id');

        $this->from('/cuanjujur')->post('/cuanjujur/alternatives', [
            'ingredient_id' => $berasId,
            'substitute_id' => $minyakId,
        ])->assertRedirect('/cuanjujur')
            ->assertSessionHas('msg', 'Bahan pengganti resmi berhasil ditambahkan.');

        $alt = DB::table('cj_alternatives')->where(['ingredient_id' => $berasId, 'substitute_id' => $minyakId])->first();
        $this->assertNotNull($alt);

        DB::table('cj_price_history')->insert([
            'ingredient_id' => $berasId,
            'old_price' => 14,
            'new_price' => 16,
            'created_at' => now(),
        ]);

        $this->get('/cuanjujur')
            ->assertSee('Grafik Tren Harga Bahan (0 Token)')
            ->assertSee('Tren Harga Beras');

        $this->from('/cuanjujur')->post("/cuanjujur/alternatives/{$alt->id}/delete")
            ->assertRedirect('/cuanjujur');

        $this->assertDatabaseMissing('cj_alternatives', ['id' => $alt->id]);
    }
}
