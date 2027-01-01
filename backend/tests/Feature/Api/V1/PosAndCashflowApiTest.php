<?php

namespace Tests\Feature\Api\V1;

use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Enums\SaleStatus;
use App\Models\CashTransaction;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosAndCashflowApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_catalog_returns_aggregated_categories_products_promos_and_methods(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $token = $owner->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/pos/catalog')
            ->assertOk()
            ->assertJsonCount(2, 'data.payment_methods')
            ->assertJsonStructure([
                'message',
                'data' => [
                    'categories' => [['id', 'name']],
                    'products' => [['id', 'name', 'category_id', 'selling_price']],
                    'promotions' => [['id', 'name', 'normal_price', 'promo_price', 'savings', 'items']],
                    'payment_methods' => [['value', 'label']],
                    'qris_config' => ['qris_mode', 'badge_label', 'provider', 'environment'],
                ],
            ]);
    }

    public function test_pos_checkout_creates_sale_auto_cashflow_deducts_stock_and_void_reverses_all(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $token = $owner->createToken('test')->plainTextToken;

        $geprek = Product::forRestaurant($restaurant)->where('name', 'Ayam Geprek Original')->with('recipes.ingredient')->firstOrFail();
        $esTeh = Product::forRestaurant($restaurant)->where('name', 'Es Teh Manis')->firstOrFail();
        $promo = Promotion::forRestaurant($restaurant)->activeNow()->firstOrFail();

        $firstRecipe = $geprek->recipes->first();
        $stockBefore = $firstRecipe ? (float) $firstRecipe->ingredient->stock : null;

        // Underpaid cash rejected
        $this->withToken($token)->postJson('/api/v1/sales', [
            'items' => [['product_id' => $geprek->id, 'quantity' => 2]],
            'payment_method' => 'cash',
            'paid_amount' => 10000,
        ])->assertUnprocessable()->assertJsonValidationErrors('paid_amount');

        // Happy path checkout
        $checkout = $this->withToken($token)->postJson('/api/v1/sales', [
            'items' => [
                ['product_id' => $geprek->id, 'quantity' => 2],
                ['product_id' => $esTeh->id, 'quantity' => 1],
            ],
            'promotions' => [
                ['promotion_id' => $promo->id, 'quantity' => 1],
            ],
            'payment_method' => 'cash',
            'discount' => 2000,
            'paid_amount' => 100000,
            'note' => 'Tanpa timun',
        ])->assertCreated()
            ->assertJsonPath('data.total', 64000)
            ->assertJsonPath('data.discount', 5000)
            ->assertJsonPath('data.grand_total', 59000)
            ->assertJsonPath('data.change_amount', 41000)
            ->assertJsonPath('data.cash_transaction_status', 'posted')
            ->assertJsonStructure(['meta' => ['stock_warnings', 'restaurant']]);

        $saleId = $checkout->json('data.id');
        $cashTx = CashTransaction::where('sale_id', $saleId)->firstOrFail();
        $this->assertSame(CashTransactionType::In, $cashTx->type);
        $this->assertSame(59000.0, (float) $cashTx->amount);

        // Paginated list & detail
        $this->withToken($token)->getJson('/api/v1/sales?per_page=5')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'last_page', 'total'], 'links']);

        $this->withToken($token)->getJson("/api/v1/sales/{$saleId}")
            ->assertOk()
            ->assertJsonPath('data.id', $saleId);

        // Void sale reverses cashflow & restores stock
        $this->withToken($token)->postJson("/api/v1/sales/{$saleId}/void", [
            'reason' => 'Salah input pesanan',
        ])->assertOk()
            ->assertJsonPath('data.status', SaleStatus::Void->value)
            ->assertJsonPath('data.cash_transaction_status', CashTransactionStatus::Void->value);

        if ($firstRecipe && $stockBefore !== null) {
            $this->assertEqualsWithDelta($stockBefore, (float) $firstRecipe->ingredient->refresh()->stock, 0.01);
        }
    }

    public function test_manual_cashflow_with_purchase_items_auto_restocks_and_void_guard(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $token = $owner->createToken('test')->plainTextToken;

        $ingredient = Ingredient::forRestaurant($restaurant)->where('unit', 'gram')->firstOrFail();
        $stockBefore = (float) $ingredient->stock;

        $this->withToken($token)->getJson('/api/v1/cash-transactions?per_page=10')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonStructure([
                'data',
                'meta' => ['summary' => ['total_in', 'total_out', 'ending_balance'], 'pos_in_count', 'manual_in_count'],
                'links',
            ]);

        $created = $this->withToken($token)->postJson('/api/v1/cash-transactions', [
            'type' => 'out',
            'category' => 'belanja_bahan',
            'amount' => 120000,
            'transaction_date' => now('Asia/Jakarta')->toIso8601String(),
            'description' => 'Belanja pasar pagi',
            'purchase_items' => [
                [
                    'ingredient_id' => $ingredient->id,
                    'quantity' => 2,
                    'input_unit' => 'kg',
                    'unit_price' => 60000,
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.source', 'manual')
            ->assertJsonPath('data.amount', 120000);

        $this->assertEqualsWithDelta($stockBefore + 2000.0, (float) $ingredient->refresh()->stock, 0.01);
        $manualTxId = $created->json('data.id');

        // Void manual cash succeeds
        $this->withToken($token)->postJson("/api/v1/cash-transactions/{$manualTxId}/void")
            ->assertOk()
            ->assertJsonPath('data.status', 'void');

        // Void POS cash through manual cash endpoint rejected 422
        $posCash = CashTransaction::forRestaurant($restaurant)->whereNotNull('sale_id')->firstOrFail();
        $this->withToken($token)->postJson("/api/v1/cash-transactions/{$posCash->id}/void")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cash_transaction');
    }

    public function test_cross_tenant_sales_and_cashflow_access_is_forbidden(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        $sale = Sale::forRestaurant($restaurant)->firstOrFail();
        $cash = CashTransaction::forRestaurant($restaurant)->whereNull('sale_id')->firstOrFail();

        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Sari']);
        $otherToken = $otherOwner->createToken('other')->plainTextToken;

        $this->withToken($otherToken)->getJson("/api/v1/sales/{$sale->id}")->assertForbidden();
        $this->withToken($otherToken)->postJson("/api/v1/sales/{$sale->id}/void")->assertForbidden();
        $this->withToken($otherToken)->postJson("/api/v1/cash-transactions/{$cash->id}/void")->assertForbidden();
    }

    public function test_api_v1_qris_checkout_and_sandbox_simulation_lifecycle(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $product = Product::forRestaurant($restaurant)->firstOrFail();
        $token = $owner->createToken('flutter-test')->plainTextToken;

        $checkout = $this->withToken($token)->postJson('/api/v1/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'qris',
        ])->assertCreated()
            ->assertJsonPath('data.status', SaleStatus::Pending->value)
            ->assertJsonPath('data.payment.provider', 'midtrans')
            ->assertJsonPath('data.payment.can_simulate_paid', true);

        $saleId = $checkout->json('data.id');

        $this->withToken($token)->postJson("/api/v1/sales/{$saleId}/simulate-payment")
            ->assertOk()
            ->assertJsonPath('data.status', SaleStatus::Paid->value)
            ->assertJsonPath('data.cash_transaction_status', CashTransactionStatus::Posted->value);
    }
}
