<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\SerbaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingsScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_and_update_restaurant_settings_and_opening_balance(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();
        $restaurant = Restaurant::where('owner_id', $owner->id)->firstOrFail();

        $this->actingAs($owner)->get('/settings')
            ->assertOk()
            ->assertSee('Pengaturan Restoran &amp; Akun', false)
            ->assertSee('Pengaturan Pembayaran QRIS')
            ->assertSee('QRIS Warung (Lokal)')
            ->assertSee('Midtrans')
            ->assertSee('Ayam Geprek Mas Beni');

        $this->actingAs($owner)
            ->put('/settings/restaurant', [
                'name' => 'Ayam Geprek Mas Beni Cabang 1',
                'phone' => '0813-9988-7766',
                'address' => 'Jl. Braga No. 12, Bandung',
                'opening_cash_balance' => 5000000,
            ])
            ->assertRedirect(route('settings.index'))
            ->assertSessionHas('status');

        $restaurant->refresh();
        $this->assertSame('Ayam Geprek Mas Beni Cabang 1', $restaurant->name);
        $this->assertSame('0813-9988-7766', $restaurant->phone);
        $this->assertEquals(5000000.0, (float) $restaurant->opening_cash_balance);
    }

    public function test_owner_can_update_profile_and_password_with_current_password_check(): void
    {
        $this->seed(SerbaiSeeder::class);
        $owner = User::where('name', 'Beni')->firstOrFail();

        $this->actingAs($owner)
            ->put('/settings/profile', [
                'owner_name' => 'Beni Pratama',
                'email' => 'beni.pratama@umkm.test',
            ])
            ->assertRedirect(route('settings.index'));

        $this->assertSame('Beni Pratama', $owner->refresh()->name);
        $this->assertSame('beni.pratama@umkm.test', $owner->email);

        // Wrong current password rejected
        $this->actingAs($owner)
            ->from('/settings')
            ->put('/settings/password', [
                'current_password' => 'salah-banget',
                'password' => 'baru123456',
                'password_confirmation' => 'baru123456',
            ])
            ->assertSessionHasErrors('current_password');

        // Correct current password updates hash
        $this->actingAs($owner)
            ->put('/settings/password', [
                'current_password' => 'password123',
                'password' => 'baru123456',
                'password_confirmation' => 'baru123456',
            ])
            ->assertRedirect(route('settings.index'));

        $this->assertTrue(Hash::check('baru123456', $owner->refresh()->password));
    }
}
