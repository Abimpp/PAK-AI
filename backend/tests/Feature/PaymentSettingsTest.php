<?php

namespace Tests\Feature;

use App\Enums\PaymentGatewayEnvironment;
use App\Enums\QrisMode;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Payment\QrisPayloadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Storage::fake('public');
    }

    private function sampleStaticQris(): string
    {
        $svc = new QrisPayloadService;
        $tlv = static fn (string $tag, string $val): string => $tag.sprintf('%02d', strlen($val)).$val;
        $body = $tlv('00', '01')
            .$tlv('01', '11')
            .$tlv('26', $tlv('00', 'ID.CO.BANK').$tlv('02', 'ID1020099999999'))
            .$tlv('51', $tlv('00', 'ID.CO.QRIS.WWW').$tlv('02', 'ID1020099999999'))
            .$tlv('52', '5812')
            .$tlv('53', '360')
            .$tlv('58', 'ID')
            .$tlv('59', 'WARUNG UJI')
            .$tlv('60', 'BANDUNG')
            .'6304';

        return $body.$svc->calculateCrc16($body);
    }

    public function test_upload_replace_remove_qris_image_and_reject_svg(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id]);

        // Reject SVG upload (Stored XSS protection)
        $this->actingAs($owner)->from('/settings')->put('/settings/payment', [
            'qris_mode' => 'local',
            'qris_image' => UploadedFile::fake()->create('qris.svg', 10, 'image/svg+xml'),
        ])->assertSessionHasErrors('qris_image');

        // Upload PNG
        $this->actingAs($owner)->put('/settings/payment', [
            'qris_mode' => 'local',
            'qris_static_payload' => $this->sampleStaticQris(),
            'qris_image' => UploadedFile::fake()->image('qris1.png', 200, 200),
        ])->assertRedirect(route('settings.index'));

        $firstPath = $restaurant->refresh()->qris_image_path;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        // Replace deletes old file
        $this->actingAs($owner)->put('/settings/payment', [
            'qris_mode' => 'local',
            'qris_image' => UploadedFile::fake()->image('qris2.jpg', 200, 200),
        ])->assertRedirect(route('settings.index'));

        $secondPath = $restaurant->refresh()->qris_image_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // Remove deletes file
        $this->actingAs($owner)->put('/settings/payment', [
            'qris_mode' => 'local',
            'remove_qris_image' => '1',
        ])->assertRedirect(route('settings.index'));

        $this->assertNull($restaurant->refresh()->qris_image_path);
        Storage::disk('public')->assertMissing($secondPath);
    }

    public function test_encrypts_credentials_hides_in_json_preserves_key_and_clears_on_flag(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id]);

        $secret = 'SB-Mid-server-SUPERSECRET999';
        $this->actingAs($owner)->put('/settings/payment', [
            'qris_mode' => 'gateway',
            'payment_gateway_environment' => 'sandbox',
            'midtrans_server_key' => $secret,
            'midtrans_client_key' => 'SB-Mid-client-123',
        ])->assertRedirect(route('settings.index'));

        // Raw DB value must be encrypted (not plaintext)
        $rawColumn = DB::table('restaurants')->where('id', $restaurant->id)->value('payment_gateway_credentials');
        $this->assertIsString($rawColumn);
        $this->assertStringNotContainsString($secret, $rawColumn);

        // Model serialization must hide raw credentials
        $restaurant->refresh();
        $this->assertArrayNotHasKey('payment_gateway_credentials', $restaurant->toArray());
        $this->assertSame(QrisMode::Gateway, $restaurant->qris_mode);
        $this->assertSame($secret, $restaurant->safeGatewayCredentials()['sandbox']['server_key']);

        // Partial update with empty key preserves existing secret
        $this->actingAs($owner)->put('/settings/payment', [
            'qris_mode' => 'gateway',
            'payment_gateway_environment' => 'sandbox',
            'midtrans_server_key' => '',
        ])->assertRedirect(route('settings.index'));
        $this->assertSame($secret, $restaurant->refresh()->safeGatewayCredentials()['sandbox']['server_key']);

        // Clear flag removes credentials
        $this->actingAs($owner)->put('/settings/payment', [
            'qris_mode' => 'gateway',
            'payment_gateway_environment' => 'sandbox',
            'clear_gateway_credentials' => '1',
        ])->assertRedirect(route('settings.index'));
        $this->assertFalse($restaurant->refresh()->hasCustomGatewayCredentials(PaymentGatewayEnvironment::Sandbox));
    }

    public function test_production_mode_requires_server_key_and_test_connection_works(): void
    {
        $owner = User::factory()->create();
        Restaurant::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($owner)->from('/settings')->put('/settings/payment', [
            'qris_mode' => 'gateway',
            'payment_gateway_environment' => 'production',
        ])->assertSessionHasErrors('midtrans_server_key');

        // Local simulator fallback when no key in sandbox
        $this->actingAs($owner)->postJson('/settings/payment/test-connection', [
            'payment_gateway_environment' => 'sandbox',
        ])->assertOk()->assertJsonPath('mode', 'local_simulator');

        // 404 from Midtrans ping means auth valid
        Http::fake([
            'api.sandbox.midtrans.com/v2/serbai-ping-check/status' => Http::sequence()
                ->push(['status_code' => '404', 'status_message' => "Transaction doesn't exist."], 404)
                ->push(['status_code' => '401', 'status_message' => 'Unknown Merchant server_key'], 401),
        ]);

        $this->actingAs($owner)->postJson('/settings/payment/test-connection', [
            'payment_gateway_environment' => 'sandbox',
            'midtrans_server_key' => 'SB-Mid-server-VALID',
        ])->assertOk()->assertJsonPath('ok', true);

        $this->actingAs($owner)->postJson('/settings/payment/test-connection', [
            'payment_gateway_environment' => 'sandbox',
            'midtrans_server_key' => 'SB-Mid-server-INVALID',
        ])->assertUnprocessable()->assertJsonPath('ok', false);

        // Validate EMVCo endpoint
        $this->actingAs($owner)->postJson('/settings/payment/validate-qris', [
            'payload' => $this->sampleStaticQris(),
        ])->assertOk()->assertJsonPath('data.merchant_name', 'WARUNG UJI');
    }
}
