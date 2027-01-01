<?php

namespace Tests\Feature;

use App\Enums\AiRecommendationType;
use App\Enums\RecommendationStatus;
use App\Models\AiRecommendation;
use App\Models\Restaurant;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_owner_sees_live_dashboard_metrics_and_wcag_landmarks(): void
    {
        $this->seed(SerbaiSeeder::class);

        $owner = User::where('name', 'Beni')->firstOrFail();

        $response = $this->actingAs($owner)->get('/dashboard');

        $response->assertOk()
            ->assertSee('Dashboard Ringkasan')
            ->assertSee('Selamat Datang, Beni')
            ->assertSee('Ayam Geprek Mas Beni')
            ->assertSee('Total Penjualan')
            ->assertSee('Total Kas Keluar')
            ->assertSee('Estimasi Laba Kotor (HPP)')
            ->assertSee('Total Transaksi')
            ->assertSee('Arus Kas Masuk vs Kas Keluar (30 Hari)')
            ->assertSee('4 / 5 Slot Pending')
            ->assertSee('Best Seller')
            ->assertSee('Worst Seller')
            ->assertSee('Peringatan Bahan Baku')
            ->assertSee('Transaksi Kasir Terbaru')
            ->assertSee('Lewati ke konten utama');
    }

    public function test_dashboard_period_filters_work_for_today_7d_month_and_custom(): void
    {
        $this->seed(SerbaiSeeder::class);

        $owner = User::where('name', 'Beni')->firstOrFail();

        $this->actingAs($owner)->get('/dashboard?period=today')->assertOk()->assertSee('Performa Menu Hari Ini');
        $this->actingAs($owner)->get('/dashboard?period=7d')->assertOk()->assertSee('Performa Menu 7 Hari Terakhir');
        $this->actingAs($owner)->get('/dashboard?period=month')->assertOk()->assertSee('Performa Menu Bulan Ini');
        $this->actingAs($owner)->get('/dashboard?period=custom&start_date=2026-12-20&end_date=2026-12-01')
            ->assertOk()
            ->assertSee('Performa Menu Periode Pilihan');
    }

    public function test_dashboard_isolates_tenant_data_between_restaurant_owners(): void
    {
        $this->seed(SerbaiSeeder::class);

        $otherOwner = User::factory()->create(['name' => 'Sari']);
        $otherRestaurant = Restaurant::factory()->create([
            'owner_id' => $otherOwner->id,
            'name' => 'Warung Soto Mba Sari',
            'opening_cash_balance' => 1000000,
        ]);

        AiRecommendation::create([
            'restaurant_id' => $otherRestaurant->id,
            'user_id' => $otherOwner->id,
            'type' => AiRecommendationType::Bundling,
            'status' => RecommendationStatus::Pending,
            'title' => 'Paket Soto Hangat Mba Sari',
            'explanation' => 'Bundling khusus tenant kedua.',
            'recommendation_data' => ['normal_price' => 25000, 'promo_price' => 21000, 'estimated_margin' => 0.40],
        ]);

        $pendingSale = Sale::factory()->pendingQris('midtrans', 'sandbox')->create([
            'restaurant_id' => $otherRestaurant->id,
            'cashier_id' => $otherOwner->id,
            'invoice_number' => 'INV-20261230-DASH1',
        ]);

        $response = $this->actingAs($otherOwner)->get('/dashboard');

        $response->assertOk()
            ->assertSee('Selamat Datang, Sari')
            ->assertSee('Warung Soto Mba Sari')
            ->assertSee('1 / 5 Slot Pending')
            ->assertSee('Paket Soto Hangat Mba Sari')
            ->assertSee('INV-20261230-DASH1')
            ->assertSee('/transactions?sale='.$pendingSale->id, false)
            ->assertSee('Menunggu')
            ->assertDontSee('Ayam Geprek Mas Beni')
            ->assertDontSee('Paket Hemat Sore: Ayam Geprek Original');
    }
}
