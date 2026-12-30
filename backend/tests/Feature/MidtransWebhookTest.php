<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SaleStatus;
use App\Models\CashTransaction;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function sign(string $orderId, string $statusCode, string $grossAmount, string $serverKey): string
    {
        return hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);
    }

    public function test_valid_webhook_settles_sale_once_and_duplicate_is_idempotent(): void
    {
        $serverKey = 'SB-Mid-server-WEBHOOKKEY';
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->withMidtransSandbox($serverKey)->create(['owner_id' => $owner->id]);
        $sale = Sale::factory()->pendingQris('midtrans', 'sandbox')->create([
            'restaurant_id' => $restaurant->id,
            'cashier_id' => $owner->id,
            'invoice_number' => 'INV-20261230-WH001',
            'payment_reference' => 'INV-20261230-WH001',
            'total' => 59000,
            'grand_total' => 59000,
            'payment_metadata' => [
                'environment' => 'sandbox',
                'credential_source' => 'custom',
                'is_simulated' => false,
                'attempt_history' => [],
            ],
        ]);

        $payload = [
            'order_id' => 'INV-20261230-WH001',
            'status_code' => '200',
            'gross_amount' => '59000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'mid-wh-1',
            'signature_key' => $this->sign('INV-20261230-WH001', '200', '59000.00', $serverKey),
        ];

        $this->postJson('/api/v1/webhooks/midtrans', $payload)
            ->assertOk()
            ->assertJsonPath('data.status', 'settled');

        $this->postJson('/api/v1/webhooks/midtrans', $payload)
            ->assertOk()
            ->assertJsonPath('data.reason', 'already_settled');

        $this->assertSame(SaleStatus::Paid, $sale->refresh()->status);
        $this->assertSame(1, CashTransaction::where('sale_id', $sale->id)->count());
    }

    public function test_invalid_signature_returns_403(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->withMidtransSandbox('SB-Mid-server-REALKEY')->create(['owner_id' => $owner->id]);
        Sale::factory()->pendingQris('midtrans', 'sandbox')->create([
            'restaurant_id' => $restaurant->id,
            'cashier_id' => $owner->id,
            'invoice_number' => 'INV-20261230-BAD1',
            'payment_reference' => 'INV-20261230-BAD1',
            'grand_total' => 20000,
            'total' => 20000,
            'payment_metadata' => ['environment' => 'sandbox', 'credential_source' => 'custom'],
        ]);

        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => 'INV-20261230-BAD1',
            'status_code' => '200',
            'gross_amount' => '20000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'palsu-banget',
        ])->assertForbidden();
    }

    public function test_probe_and_unknown_order_return_200_ignored(): void
    {
        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => 'payment_notif_test_123456',
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'ignored',
        ])->assertOk()->assertJsonPath('data.reason', 'test_notification');

        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => 'INV-UNKNOWN-99999',
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'ignored',
        ])->assertOk()->assertJsonPath('data.reason', 'unknown_order');
    }

    public function test_late_settlement_after_switch_to_cash_or_void_is_logged_without_double_cash(): void
    {
        $serverKey = 'SB-Mid-server-LATEKEY';
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->withMidtransSandbox($serverKey)->create(['owner_id' => $owner->id]);

        // Switched to Cash earlier, old QR reference arrives late
        $switchedSale = Sale::factory()->create([
            'restaurant_id' => $restaurant->id,
            'cashier_id' => $owner->id,
            'invoice_number' => 'INV-20261230-LATE1',
            'payment_method' => PaymentMethod::Cash,
            'payment_provider' => 'cash',
            'payment_reference' => 'INV-20261230-LATE1',
            'total' => 30000,
            'grand_total' => 30000,
            'status' => SaleStatus::Paid,
            'payment_status' => PaymentStatus::Settled,
            'payment_metadata' => [
                'environment' => 'sandbox',
                'credential_source' => 'custom',
                'switched_from_qris_reference' => 'INV-20261230-LATE1',
                'attempt_history' => ['INV-20261230-LATE1'],
            ],
        ]);

        CashTransaction::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'sale_id' => $switchedSale->id,
            'type' => 'in',
            'category' => 'penjualan',
            'description' => 'Tunai',
            'amount' => 30000,
            'status' => 'posted',
            'transaction_date' => now(),
        ]);

        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => 'INV-20261230-LATE1',
            'status_code' => '200',
            'gross_amount' => '30000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'late-tx-1',
            'signature_key' => $this->sign('INV-20261230-LATE1', '200', '30000.00', $serverKey),
        ])->assertOk()->assertJsonPath('data.reason', 'late_settlement_logged');

        $this->assertSame(1, CashTransaction::where('sale_id', $switchedSale->id)->count());
        $this->assertNotEmpty($switchedSale->refresh()->payment_metadata['late_gateway_settlement'] ?? null);
    }

    public function test_expire_and_cancel_webhook_events_update_status(): void
    {
        $serverKey = 'SB-Mid-server-EXPKEY';
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->withMidtransSandbox($serverKey)->create(['owner_id' => $owner->id]);

        $expireSale = Sale::factory()->pendingQris('midtrans', 'sandbox')->create([
            'restaurant_id' => $restaurant->id,
            'cashier_id' => $owner->id,
            'invoice_number' => 'INV-20261230-EXP1',
            'payment_reference' => 'INV-20261230-EXP1',
            'total' => 25000,
            'grand_total' => 25000,
            'payment_metadata' => ['environment' => 'sandbox', 'credential_source' => 'custom'],
        ]);

        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => 'INV-20261230-EXP1',
            'status_code' => '202',
            'gross_amount' => '25000.00',
            'transaction_status' => 'expire',
            'signature_key' => $this->sign('INV-20261230-EXP1', '202', '25000.00', $serverKey),
        ])->assertOk()->assertJsonPath('data.status', 'expired');

        $this->assertSame(PaymentStatus::Expired, $expireSale->refresh()->payment_status);

        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => 'INV-20261230-EXP1',
            'status_code' => '202',
            'gross_amount' => '25000.00',
            'transaction_status' => 'cancel',
            'signature_key' => $this->sign('INV-20261230-EXP1', '202', '25000.00', $serverKey),
        ])->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(SaleStatus::Void, $expireSale->refresh()->status);
    }
}
