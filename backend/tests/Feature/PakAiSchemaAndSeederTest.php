<?php

namespace Tests\Feature;

use App\Enums\AiRecommendationType;
use App\Enums\CashCategory;
use App\Enums\RecommendationStatus;
use App\Models\AgentExecutionLog;
use App\Models\AiRecommendation;
use App\Models\CashTransaction;
use App\Models\Category;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Ingredient;
use App\Models\IngredientPriceHistory;
use App\Models\Product;
use App\Models\ProfitTarget;
use App\Models\Promotion;
use App\Models\PromotionDetail;
use App\Models\PurchaseDetail;
use App\Models\Recipe;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use App\Support\ActiveRestaurantContext;
use App\Support\Format;
use Database\Seeders\PakAiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PakAiSchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_mengisi_seluruh_18_tabel_domain_untuk_ayam_geprek_mas_beni(): void
    {
        $this->seed(PakAiSeeder::class);

        $owner = User::where('email', 'beni@ayamgeprekmasbeni.id')->firstOrFail();
        $restaurant = app(ActiveRestaurantContext::class)->resolveOrFail($owner);

        $this->assertSame('Beni', $owner->name);
        $this->assertSame('Ayam Geprek Mas Beni', $restaurant->name);
        $this->assertSame(3, Category::forRestaurant($restaurant)->count());
        $this->assertSame(9, Product::forRestaurant($restaurant)->count());
        $this->assertSame(10, Ingredient::forRestaurant($restaurant)->count());
        $this->assertGreaterThanOrEqual(20, Recipe::count());
        $this->assertSame(30, IngredientPriceHistory::count());
        $this->assertSame(1, ProfitTarget::forRestaurant($restaurant)->count());
        $this->assertSame(26, Sale::forRestaurant($restaurant)->count());
        $this->assertGreaterThan(50, SaleDetail::count());
        $this->assertSame(30, CashTransaction::forRestaurant($restaurant)->count());
        $this->assertSame(3, PurchaseDetail::count());
        $this->assertSame(3, Promotion::forRestaurant($restaurant)->count());
        $this->assertSame(8, PromotionDetail::count());
        $this->assertSame(2, ChatSession::forRestaurant($restaurant)->count());
        $this->assertSame(2, ChatMessage::count());
        $this->assertSame(6, AgentExecutionLog::forRestaurant($restaurant)->count());

        // Kuota pending promo AI harus 4/5 (terpisah dari alternatif bahan & penyesuaian harga)
        $this->assertSame(4, AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count());
        $this->assertSame(6, AiRecommendation::forRestaurant($restaurant)->count());
    }

    public function test_isolasi_multi_tenant_antar_restoran(): void
    {
        $restoA = Restaurant::factory()->create(['name' => 'Warung A']);
        $restoB = Restaurant::factory()->create(['name' => 'Warung B']);

        $catA = Category::factory()->create(['restaurant_id' => $restoA->id, 'name' => 'Makanan']);
        $catB = Category::factory()->create(['restaurant_id' => $restoB->id, 'name' => 'Makanan']);

        Product::factory()->create(['restaurant_id' => $restoA->id, 'category_id' => $catA->id, 'name' => 'Menu A']);
        Product::factory()->create(['restaurant_id' => $restoB->id, 'category_id' => $catB->id, 'name' => 'Menu B']);

        Ingredient::factory()->create(['restaurant_id' => $restoA->id, 'name' => 'Bahan A']);
        Ingredient::factory()->create(['restaurant_id' => $restoB->id, 'name' => 'Bahan B']);

        AiRecommendation::factory()->create([
            'restaurant_id' => $restoA->id,
            'user_id' => $restoA->owner_id,
            'type' => AiRecommendationType::Bundling,
            'status' => RecommendationStatus::Pending,
        ]);

        $this->assertSame(['Menu A'], Product::forRestaurant($restoA)->pluck('name')->all());
        $this->assertSame(['Menu B'], Product::forRestaurant($restoB)->pluck('name')->all());
        $this->assertSame(['Bahan A'], Ingredient::forRestaurant($restoA)->pluck('name')->all());
        $this->assertSame(1, AiRecommendation::forRestaurant($restoA)->pendingPromoQueue()->count());
        $this->assertSame(0, AiRecommendation::forRestaurant($restoB)->pendingPromoQueue()->count());
    }

    public function test_helper_format_rupiah_dan_aturan_kategori_kas(): void
    {
        $this->assertSame('Rp 22.000', Format::rupiah(22000));
        $this->assertSame('+ Rp 53.000', Format::rupiah(53000, true));
        $this->assertSame('- Rp 5.000', Format::rupiah(-5000));
        $this->assertSame('46,8%', Format::percent(0.468));

        $this->assertTrue(CashCategory::Penjualan->isRevenue());
        $this->assertFalse(CashCategory::Modal->isRevenue());
        $this->assertFalse(CashCategory::Pinjaman->isRevenue());
        $this->assertTrue(CashCategory::BelanjaBahan->isOperatingExpense());
        $this->assertFalse(CashCategory::Cicilan->isOperatingExpense());
        $this->assertFalse(CashCategory::Prive->isOperatingExpense());
    }
}
