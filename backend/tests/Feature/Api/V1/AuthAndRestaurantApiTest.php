<?php

namespace Tests\Feature\Api\V1;

use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthAndRestaurantApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_return_401(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->getJson('/api/v1/restaurant')->assertUnauthorized();
        $this->getJson('/api/v1/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/pos/catalog')->assertUnauthorized();
    }

    public function test_owner_can_register_and_auto_creates_restaurant_with_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Rina',
            'email' => 'rina@dapurrina.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'restaurant_name' => 'Dapur Rina',
            'phone' => '081234567890',
            'address' => 'Jl. Melati No. 5',
            'device_name' => 'android-pixel',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.name', 'Rina')
            ->assertJsonPath('data.user.email', 'rina@dapurrina.test')
            ->assertJsonPath('data.restaurant.name', 'Dapur Rina')
            ->assertJsonPath('data.restaurant.opening_cash_balance', 0)
            ->assertJsonPath('data.restaurant.payment_settings.qris_mode', 'local');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertDatabaseHas('restaurants', ['name' => 'Dapur Rina']);
        $this->assertSame(1, PersonalAccessToken::count());
    }

    public function test_login_multi_device_and_logout_only_revokes_current_token(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();

        $this->postJson('/api/v1/auth/login', [
            'email' => $owner->email,
            'password' => 'password-salah',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $deviceA = $this->postJson('/api/v1/auth/login', [
            'email' => $owner->email,
            'password' => 'password123',
            'device_name' => 'hp-kasir',
        ])->assertOk()->assertJsonPath('data.restaurant.name', 'Ayam Geprek Mas Beni');

        $deviceB = $this->postJson('/api/v1/auth/login', [
            'email' => $owner->email,
            'password' => 'password123',
            'device_name' => 'tablet-owner',
        ])->assertOk();

        $tokenA = $deviceA->json('data.token');
        $tokenB = $deviceB->json('data.token');

        $this->assertSame(2, $owner->tokens()->count());

        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertSame(1, $owner->tokens()->count());

        // Reset auth guard cache between requests in the same test process
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$tokenB)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.name', 'Beni');
    }

    public function test_owner_can_update_profile_password_and_restaurant_settings(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $token = $owner->createToken('test-device')->plainTextToken;

        $this->withToken($token)->putJson('/api/v1/auth/profile', [
            'name' => 'Beni Pratama',
            'email' => 'beni.baru@serbai.test',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Beni Pratama')
            ->assertJsonPath('data.email', 'beni.baru@serbai.test');

        $this->withToken($token)->putJson('/api/v1/auth/password', [
            'current_password' => 'salah-banget',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->withToken($token)->putJson('/api/v1/auth/password', [
            'current_password' => 'password123',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertOk();

        $this->withToken($token)->getJson('/api/v1/restaurant')
            ->assertOk()
            ->assertJsonPath('data.name', 'Ayam Geprek Mas Beni')
            ->assertJsonPath('data.payment_settings.qris_mode', 'gateway');

        $this->withToken($token)->getJson('/api/v1/restaurant/payment-settings')
            ->assertOk()
            ->assertJsonPath('data.provider', 'midtrans')
            ->assertJsonPath('data.environment', 'sandbox');

        $this->withToken($token)->postJson('/api/v1/restaurant/payment-settings/test-connection', [
            'payment_gateway_environment' => 'sandbox',
        ])->assertOk()->assertJsonPath('data.ok', true);

        $this->withToken($token)->putJson('/api/v1/restaurant', [
            'name' => 'Ayam Geprek Mas Beni Cabang 1',
            'phone' => '081111222333',
            'address' => 'Jl. Sudirman No. 12',
            'opening_cash_balance' => 3500000,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Ayam Geprek Mas Beni Cabang 1')
            ->assertJsonPath('data.opening_cash_balance', 3500000);
    }

    public function test_dashboard_returns_analytics_for_all_period_modes(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $token = $owner->createToken('test-device')->plainTextToken;

        foreach (['today', '7d', 'month'] as $period) {
            $this->withToken($token)->getJson('/api/v1/dashboard?period='.$period)
                ->assertOk()
                ->assertJsonPath('meta.period_key', $period)
                ->assertJsonStructure([
                    'message',
                    'data' => [
                        'period' => ['start', 'end'],
                        'kpis' => [
                            'total_sales',
                            'total_cash_out',
                            'estimated_gross_profit',
                            'operating_cash_profit',
                            'ending_cash_balance',
                            'total_transactions',
                        ],
                        'cashflow_chart' => ['labels', 'cash_in', 'cash_out'],
                        'ai_highlight' => ['pending_count', 'max_slots', 'previews'],
                        'menu_performance' => ['best_sellers', 'worst_sellers'],
                        'ingredient_alerts',
                        'recent_sales',
                    ],
                ]);
        }

        $this->withToken($token)->getJson('/api/v1/dashboard?period=custom&start_date=2026-12-01&end_date=2026-12-20')
            ->assertOk()
            ->assertJsonPath('meta.period_key', 'custom')
            ->assertJsonPath('data.period.start', '2026-12-01')
            ->assertJsonPath('data.period.end', '2026-12-20');

        // Ensure seeded restaurant data belongs to Beni and not another tenant
        $otherOwner = User::factory()->create(['name' => 'Sari']);
        Restaurant::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Warung Sari']);
        $otherToken = $otherOwner->createToken('other')->plainTextToken;

        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.kpis.total_transactions', 0);
    }
}
