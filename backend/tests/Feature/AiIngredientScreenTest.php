<?php

namespace Tests\Feature;

use App\Enums\AiRecommendationType;
use App\Enums\RecommendationStatus;
use App\Models\AiRecommendation;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\PakAiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiIngredientScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_ingredient_alternatives_and_simulation_score(): void
    {
        $this->seed(PakAiSeeder::class);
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
        $this->seed(PakAiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        config()->set('pakai.gemini.api_key', '');
        Http::fake();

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
        $this->seed(PakAiSeeder::class);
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
