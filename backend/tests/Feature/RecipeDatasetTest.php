<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CuanJujurSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecipeDatasetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CuanJujurSeeder::class);
        $this->actingAs(User::factory()->create());
        config(['cuanjujur.key' => 'test-key', 'cuanjujur.model' => 'gemini-test']);
    }

    public function test_impor_csv_kaggle_via_ui_dan_dipakai_sebagai_sumber_utama_agent(): void
    {
        $csv = "Title,Ingredients,Steps,Loves,URL\n"
            . "\"Ayam Geprek Sambal Bawang\",\"150g ayam--25g cabai rawit--2 siung bawang putih\",\"1. Goreng ayam krispi--2. Ulek sambal dan geprek\",42,\"https://cookpad.com/id/resep/1\"\n"
            . "\"Ayam Kecap Rumahan\",\"150g ayam--20ml kecap manis\",\"1. Tumis bawang--2. Masak ayam dengan kecap\",120,\"https://cookpad.com/id/resep/2\"\n";

        $file = UploadedFile::fake()->createWithContent('dataset-ayam.csv', $csv);

        $this->from('/cuanjujur')
            ->post('/cuanjujur/recipes/import', ['csv_file' => $file])
            ->assertRedirect('/cuanjujur')
            ->assertSessionHas('msg', 'Berhasil mengimpor 2 resep kategori "ayam" ke database referensi.');

        $this->assertDatabaseHas('cj_recipe_references', [
            'category' => 'ayam',
            'title' => 'Ayam Kecap Rumahan',
            'loves' => 120,
        ]);

        // Saat Agent memanggil search_recipe_reference, hasil harus langsung dari Kaggle DB (urut loves DESC) tanpa panggil TheMealDB
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [[
                                'functionCall' => [
                                    'name' => 'search_recipe_reference',
                                    'args' => ['query' => 'ayam kecap'],
                                ],
                            ]],
                        ],
                    ]],
                ])
                ->push([
                    'candidates' => [[
                        'content' => [
                            'role' => 'model',
                            'parts' => [['text' => 'Ditemukan referensi Ayam Kecap Rumahan dari dataset Kaggle.']],
                        ],
                    ]],
                ]),
        ]);

        $this->from('/cuanjujur')
            ->post('/cuanjujur/chat', ['message' => 'Cari referensi resep ayam kecap'])
            ->assertRedirect('/cuanjujur');

        Http::assertSentCount(2);
        Http::assertSent(function (Request $req) {
            $contents = $req['contents'] ?? [];
            if (count($contents) < 3) return true;
            $resp = $contents[2]['parts'][0]['functionResponse']['response'] ?? [];
            return ($resp['references'][0]['source'] ?? null) === 'Indonesian Food Recipes (Kaggle)'
                && ($resp['references'][0]['title'] ?? null) === 'Ayam Kecap Rumahan';
        });
    }

    public function test_artisan_import_recipes_dari_file_csv(): void
    {
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'dataset-telur-' . uniqid() . '.csv';
        file_put_contents($tmp, "Title,Ingredients,Steps,Love,URL\n\"Telur Balado Padang\",\"2 butir telur--30g cabai\",\"1. Rebus telur--2. Tumis sambal\",85,\"https://cookpad.com/id/resep/9\"\n");

        try {
            $this->artisan('cuanjujur:import-recipes', ['path' => $tmp])
                ->assertExitCode(0);

            $this->assertDatabaseHas('cj_recipe_references', [
                'category' => 'telur',
                'title' => 'Telur Balado Padang',
                'loves' => 85,
            ]);
        } finally {
            @unlink($tmp);
        }
    }

    public function test_jelajah_resep_kaggle_nol_token_mengembalikan_json(): void
    {
        DB::table('cj_recipe_references')->insert([
            ['category' => 'udang', 'title' => 'Udang Saus Padang', 'ingredients' => 'udang--saus', 'steps' => 'tumis', 'loves' => 99],
            ['category' => 'udang', 'title' => 'Udang Goreng Tepung', 'ingredients' => 'udang--tepung', 'steps' => 'goreng', 'loves' => 25],
            ['category' => 'ayam', 'title' => 'Ayam Goreng', 'ingredients' => 'ayam', 'steps' => 'goreng', 'loves' => 200],
        ]);

        $this->getJson('/cuanjujur/recipes/search?q=udang&category=udang')
            ->assertStatus(200)
            ->assertJsonCount(2, 'recipes')
            ->assertJsonPath('recipes.0.title', 'Udang Saus Padang');
    }
}
