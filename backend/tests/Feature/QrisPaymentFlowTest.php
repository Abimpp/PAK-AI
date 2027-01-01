<?php

namespace Tests\Feature;

use App\Enums\CashTransactionStatus;
use App\Enums\PaymentGatewayEnvironment;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\QrisMode;
use App\Enums\SaleStatus;
use App\Models\CashTransaction;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Models\User;
use App\Services\Payment\QrisPayloadService;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class QrisPaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function buildStaticQris(): string
    {
        $svc = new QrisPayloadService;
        $tlv = static fn (string $tag, string $val): string => $tag.sprintf('%02d', strlen($val)).$val;
        $body = $tlv('00', '01')
            .$tlv('01', '11')
            .$tlv('26', $tlv('00', 'ID.CO.BANK').$tlv('02', 'ID1020000012345'))
            .$tlv('51', $tlv('00', 'ID.CO.QRIS.WWW').$tlv('02', 'ID1020000012345'))
            .$tlv('52', '5812')
            .$tlv('53', '360')
            .$tlv('58', 'ID')
            .$tlv('59', 'WARUNG SARI')
            .$tlv('60', 'BANDUNG')
            .'6304';

        return $body.$svc->calculateCrc16($body);
    }

    public function test_default_modes_for_demo_account_and_newly_registered_restaurants(): void
    {
        $this->seed(SerbaiSeeder::class);
        $beniRestaurant = Restaurant::where('name', 'Ayam Geprek Mas Beni')->firstOrFail();

        $this->assertSame(QrisMode::Gateway, $beniRestaurant->qris_mode);
        $this->assertSame(PaymentGatewayEnvironment::Sandbox, $beniRestaurant->payment_gateway_environment);

        $this->post('/register', [
            'name' => 'Rina',
            'email' => 'rina@web.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'restaurant_name' => 'Kedai Rina',
        ])->assertRedirect(route('dashboard'));

        $rinaRest = Restaurant::where('name', 'Kedai Rina')->firstOrFail();
        $this->assertSame(QrisMode::Local, $rinaRest->qris_mode);
    }

    public function test_transfer_payment_method_is_rejected(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $product = Product::forRestaurant($restaurant)->firstOrFail();

        $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'transfer',
        ])->assertUnprocessable()->assertJsonValidationErrors('payment_method');
    }

    public function test_local_qris_variants_hold_stock_and_cash_until_confirmed_idempotently(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $restaurant->update([
            'qris_mode' => QrisMode::Local,
            'qris_static_payload' => $this->buildStaticQris(),
        ]);

        $geprek = Product::forRestaurant($restaurant)->where('name', 'Ayam Geprek Original')->with('recipes.ingredient')->firstOrFail();
        $firstIngredient = $geprek->recipes->first()->ingredient;
        $stockBefore = (float) $firstIngredient->stock;
        $cashCountBefore = CashTransaction::forRestaurant($restaurant)->count();

        $checkout = $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [['product_id' => $geprek->id, 'quantity' => 2]],
            'payment_method' => 'qris',
        ])->assertCreated()
            ->assertJsonPath('sale.status', SaleStatus::Pending->value)
            ->assertJsonPath('sale.is_pending', true)
            ->assertJsonPath('payment.local_variant', 'dynamic_emvco')
            ->assertJsonPath('payment.estimated_mdr_fee', 0);

        $saleId = $checkout->json('sale.id');
        $qrString = $checkout->json('payment.qr_string');
        $this->assertNotEmpty($qrString);
        $this->assertStringContainsString('540536000', $qrString);

        // During Pending: stock untouched & no cash transaction created
        $this->assertEqualsWithDelta($stockBefore, (float) $firstIngredient->refresh()->stock, 0.001);
        $this->assertSame($cashCountBefore, CashTransaction::forRestaurant($restaurant)->count());

        // Confirm twice -> stock deducted once, cash row created once
        $this->actingAs($owner)->postJson("/pos/sales/{$saleId}/confirm")
            ->assertOk()
            ->assertJsonPath('sale.status', SaleStatus::Paid->value);

        $stockAfterFirst = (float) $firstIngredient->refresh()->stock;
        $this->assertLessThan($stockBefore, $stockAfterFirst);
        $this->assertSame($cashCountBefore + 1, CashTransaction::forRestaurant($restaurant)->count());

        $this->actingAs($owner)->postJson("/pos/sales/{$saleId}/confirm")
            ->assertUnprocessable();

        $this->assertEqualsWithDelta($stockAfterFirst, (float) $firstIngredient->refresh()->stock, 0.001);
        $this->assertSame($cashCountBefore + 1, CashTransaction::forRestaurant($restaurant)->count());
    }

    public function test_local_qris_manual_only_and_static_image_variants(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'owner_id' => $owner->id,
            'qris_mode' => QrisMode::Local,
            'qris_static_payload' => null,
            'qris_image_path' => null,
        ]);
        $product = Product::factory()->create(['restaurant_id' => $restaurant->id, 'selling_price' => 15000]);

        $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'qris',
        ])->assertCreated()
            ->assertJsonPath('payment.local_variant', 'manual_only');

        $restaurant->update(['qris_image_path' => 'qris/sample.png']);

        $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'qris',
        ])->assertCreated()
            ->assertJsonPath('payment.local_variant', 'static_image')
            ->assertJsonPath('payment.qr_image_url', '/storage/qris/sample.png');
    }

    public function test_midtrans_charge_success_override_guard_and_zero_orphan_on_error(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $restaurant->update([
            'payment_gateway_credentials' => ['sandbox' => ['server_key' => 'SB-Mid-server-TESTKEY123']],
        ]);
        $product = Product::forRestaurant($restaurant)->where('name', 'Ayam Geprek Original')->firstOrFail();

        // 1. Setup 3 sequential Midtrans responses:
        //    (1) success without X-Override-Notification on .test domain
        //    (2) success WITH X-Override-Notification on public HTTPS domain
        //    (3) HTTP 200 with JSON error status_code 406 (zero orphan Void invoices)
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::sequence()
                ->push([
                    'status_code' => '201',
                    'status_message' => 'QRIS transaction is created',
                    'transaction_id' => 'mid-tx-001',
                    'qr_string' => '000201010212DEMO',
                    'actions' => [
                        ['name' => 'generate-qr-code', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/mid-tx-001/qr-code'],
                        ['name' => 'generate-qr-code-v2', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/mid-tx-001/qr-code-v2'],
                    ],
                ], 201)
                ->push([
                    'status_code' => '201',
                    'transaction_id' => 'mid-tx-002',
                    'qr_string' => '000201010212DEMO2',
                ], 201)
                ->push([
                    'status_code' => '406',
                    'status_message' => 'Duplicate order ID',
                ], 200),
        ]);

        // 1. Laragon .test URL must NOT send X-Override-Notification
        config(['app.url' => 'https://SERBAI.test']);
        $salesBefore = Sale::forRestaurant($restaurant)->count();

        $res = $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'qris',
        ])->assertCreated()
            ->assertJsonPath('sale.status', 'pending')
            ->assertJsonPath('payment.gateway_transaction_id', 'mid-tx-001')
            ->assertJsonPath('payment.qr_image_v2_url', 'https://api.sandbox.midtrans.com/v2/qris/mid-tx-001/qr-code-v2')
            ->assertJsonPath('payment.estimated_mdr_fee', 126);

        $saleId = $res->json('sale.id');
        $sale = Sale::findOrFail($saleId);
        $this->assertEquals(18000.0, (float) $sale->grand_total);

        // 2. Public HTTPS URL MUST send X-Override-Notification
        config(['app.url' => 'https://serbai.example.com']);

        $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'qris',
        ])->assertCreated();

        $recorded = Http::recorded();
        $this->assertCount(2, $recorded);
        $this->assertFalse($recorded[0][0]->hasHeader('X-Override-Notification'));
        $this->assertTrue($recorded[1][0]->hasHeader('X-Override-Notification', 'https://serbai.example.com/api/v1/webhooks/midtrans'));

        // 3. HTTP 200 with JSON error status_code 406 must return 422 and create ZERO orphan Void invoices
        $countBeforeFail = Sale::forRestaurant($restaurant)->count();

        $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'qris',
        ])->assertUnprocessable()->assertJsonValidationErrors('payment_method');

        $this->assertSame($countBeforeFail, Sale::forRestaurant($restaurant)->count());
        $this->assertSame($salesBefore + 2, Sale::forRestaurant($restaurant)->count());
    }

    public function test_polling_regenerate_simulate_guard_switch_cash_cancel_and_internal_void(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();
        $product = Product::forRestaurant($restaurant)->where('name', 'Ayam Geprek Original')->with('recipes.ingredient')->firstOrFail();
        $firstIng = $product->recipes->first()->ingredient;
        $stockStart = (float) $firstIng->stock;

        // Local simulator sandbox sale
        $checkout = $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'qris',
        ])->assertCreated();

        $saleId = $checkout->json('sale.id');
        $firstRef = $checkout->json('payment.reference');

        // Regenerate creates -R1 reference <= 50 chars
        $regen = $this->actingAs($owner)->postJson("/pos/sales/{$saleId}/regenerate-qris")
            ->assertOk();
        $newRef = $regen->json('payment.reference');
        $this->assertStringEndsWith('-R1', $newRef);
        $this->assertLessThanOrEqual(50, strlen($newRef));
        $this->assertNotSame($firstRef, $newRef);

        // Simulate payment succeeds on sandbox & settles once
        $this->actingAs($owner)->postJson("/pos/sales/{$saleId}/simulate-paid")
            ->assertOk()
            ->assertJsonPath('sale.status', SaleStatus::Paid->value);

        $stockAfterPaid = (float) $firstIng->refresh()->stock;
        $this->assertLessThan($stockStart, $stockAfterPaid);

        // Void paid QRIS performs internal void: restores stock, voids cash, keeps settled payment_status
        $this->actingAs($owner)->post("/transactions/{$saleId}/void", ['reason' => 'Refund manual'])
            ->assertRedirect();

        $voided = Sale::findOrFail($saleId);
        $this->assertSame(SaleStatus::Void, $voided->status);
        $this->assertSame(PaymentStatus::Settled, $voided->payment_status);
        $this->assertNotEmpty($voided->payment_metadata['internal_void_refund_note'] ?? null);
        $this->assertEqualsWithDelta($stockStart, (float) $firstIng->refresh()->stock, 0.001);
        $this->assertSame(CashTransactionStatus::Void, CashTransaction::where('sale_id', $saleId)->firstOrFail()->status);

        // Pending cancel must NOT create phantom stock or cash rows
        $pendingCancel = $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'qris',
        ])->assertCreated();
        $cancelId = $pendingCancel->json('sale.id');

        $this->actingAs($owner)->postJson("/pos/sales/{$cancelId}/cancel")
            ->assertOk()
            ->assertJsonPath('sale.status', SaleStatus::Void->value)
            ->assertJsonPath('payment.status', PaymentStatus::Cancelled->value);

        $this->assertEqualsWithDelta($stockStart, (float) $firstIng->refresh()->stock, 0.001);
        $this->assertNull(CashTransaction::where('sale_id', $cancelId)->first());

        // Switch pending QRIS to Cash sets payment_method=cash, mdr=0, records cash with (Tunai)
        $pendingSwitch = $this->actingAs($owner)->postJson('/pos/checkout', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'qris',
        ])->assertCreated();
        $switchId = $pendingSwitch->json('sale.id');

        $this->actingAs($owner)->postJson("/pos/sales/{$switchId}/switch-cash", ['paid_amount' => 20000])
            ->assertOk()
            ->assertJsonPath('sale.payment_method', PaymentMethod::Cash->value)
            ->assertJsonPath('sale.estimated_mdr_fee', 0)
            ->assertJsonPath('sale.change_amount', 2000);

        $cashRow = CashTransaction::where('sale_id', $switchId)->firstOrFail();
        $this->assertStringContainsString('(Tunai)', $cashRow->description);

        // Cross-tenant 403 and Live/Warung simulate-paid 403
        $otherOwner = User::factory()->create();
        Restaurant::factory()->create(['owner_id' => $otherOwner->id]);
        $this->actingAs($otherOwner)->getJson("/pos/sales/{$switchId}/payment-status")->assertForbidden();

        $liveSale = Sale::factory()->pendingQris('midtrans', 'production')->create([
            'restaurant_id' => $restaurant->id,
            'cashier_id' => $owner->id,
        ]);
        $this->actingAs($owner)->postJson("/pos/sales/{$liveSale->id}/simulate-paid")->assertForbidden();
    }

    public function test_polling_settles_midtrans_payment(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->withMidtransSandbox('SB-Mid-server-POLLKEY')->create(['owner_id' => $owner->id]);
        $sale = Sale::factory()->pendingQris('midtrans', 'sandbox')->create([
            'restaurant_id' => $restaurant->id,
            'cashier_id' => $owner->id,
            'grand_total' => 25000,
            'total' => 25000,
            'payment_metadata' => [
                'qris_mode' => 'gateway',
                'environment' => 'sandbox',
                'credential_source' => 'custom',
                'is_simulated' => false,
            ],
        ]);

        Http::fake([
            "api.sandbox.midtrans.com/v2/{$sale->payment_reference}/status" => Http::response([
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'transaction_id' => 'tx-poll-1',
            ], 200),
        ]);

        $this->actingAs($owner)->getJson("/pos/sales/{$sale->id}/payment-status")
            ->assertOk()
            ->assertJsonPath('sale.status', SaleStatus::Paid->value);

        $this->assertNotNull(CashTransaction::where('sale_id', $sale->id)->first());
    }
}
