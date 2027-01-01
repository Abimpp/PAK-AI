<?php

namespace Tests\Feature;

use App\Enums\AiRecommendationType;
use App\Enums\RecommendationStatus;
use App\Models\AiRecommendation;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiIngredientScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_ingredient_alternatives_and_simulation_score(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();

        $this->actingAs($owner)->get('/ai/ingredients?w_cost=70')
            ->assertOk()
            ->assertSee('Rekomendasi Alternatif Bahan Baku')
            ->assertSee('Hemat Biaya 70%')
            ->assertSee('Cabai Rawit Merah')
            ->assertSee('Terapkan ke Resep');
    }

    public function test_owner_can_reanalyze_recipes_and_apply_alternative_creating_new_ingredient(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        // API key kosong wajib mengembalikan error eksplisit tanpa fallback palsu
        config()->set('serbai.gemini.api_key', '');
        $this->actingAs($owner)
            ->from('/ai/ingredients')
            ->post('/ai/ingredients/analyze', ['w_cost' => 60])
            ->assertRedirect('/ai/ingredients')
            ->assertSessionHasErrors('ai');

        // Dengan respons Gemini valid -> hasil simulasi skor 0-100 tercipta dan bisa diterapkan ke resep
        config()->set('serbai.gemini.api_key', 'test-fake-key');
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode([
                                    'alternative_name' => 'Blend 65% Cabai Rawit + 35% Cabai Keriting',
                                    'price_discount_percent' => 22,
                                    'quality_score' => 8.4,
                                    'quality_impact_note' => 'Tetap pedas segar dengan biaya jauh lebih hemat.',
                                ]),
                            ]],
                        ],
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode([
                                    'alternative_name' => 'Minyak Goreng Kemasan Curah Premium 18L',
                                    'price_discount_percent' => 18,
                                    'quality_score' => 8.3,
                                    'quality_impact_note' => 'Titik asap stabil dan lebih hemat per liter.',
                                ]),
                            ]],
                        ],
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode([
                                    'alternative_name' => 'Ayam Broiler Kemitraan Pemasok Lokal',
                                    'price_discount_percent' => 15,
                                    'quality_score' => 8.6,
                                    'quality_impact_note' => 'Kesegaran terjaga dengan harga grosir rutin.',
                                ]),
                            ]],
                        ],
                    ]],
                ], 200),
        ]);

        $this->actingAs($owner)
            ->post('/ai/ingredients/analyze', ['w_cost' => 60])
            ->assertRedirect()
            ->assertSessionHas('status');

        $recs = AiRecommendation::forRestaurant($restaurant)
            ->where('type', AiRecommendationType::Ingredient)
            ->where('status', RecommendationStatus::Pending)
            ->get();

        $this->assertGreaterThanOrEqual(2, $recs->count());

        $target = $recs->first();
        $altName = (string) ($target->recommendation_data['alternative_name'] ?? '');
        $affectedIds = (array) ($target->recommendation_data['affected_product_ids'] ?? []);

        $this->actingAs($owner)
            ->post("/ai/ingredients/{$target->id}/apply", [
                'product_ids' => array_slice($affectedIds, 0, 1),
            ])
            ->assertRedirect(route('ai.ingredients'))
            ->assertSessionHas('status');

        $this->assertSame(RecommendationStatus::Approved, $target->refresh()->status);

        $createdAlt = Ingredient::forRestaurant($restaurant)->where('name', $altName)->first();
        $this->assertNotNull($createdAlt);
        $this->assertTrue(
            Recipe::where('product_id', $affectedIds[0])
                ->where('ingredient_id', $createdAlt->id)
                ->exists()
        );
    }

    public function test_cross_tenant_ingredient_recommendation_actions_are_forbidden(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        $rec = AiRecommendation::forRestaurant($restaurant)
            ->where('type', AiRecommendationType::Ingredient)
            ->firstOrFail();

        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Soto Sari']);

        $this->actingAs($otherOwner)->post("/ai/ingredients/{$rec->id}/apply")->assertForbidden();
        $this->actingAs($otherOwner)->post("/ai/ingredients/{$rec->id}/reject")->assertForbidden();
    }
}
