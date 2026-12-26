<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_dan_dashboard_mengarahkan_ke_login_saat_belum_masuk(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_halaman_login_dan_register_dapat_diakses(): void
    {
        $this->get('/login')->assertStatus(200)->assertSee('Masuk ke PAK-AI');
        $this->get('/register')->assertStatus(200)->assertSee('Daftar Akun PAK-AI');
    }

    public function test_login_berhasil_mengarahkan_ke_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@umkm.test',
            'password' => 'rahasia123',
        ]);

        $this->post('/login', [
            'email' => 'owner@umkm.test',
            'password' => 'rahasia123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertRedirect('/dashboard');
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        User::factory()->create([
            'email' => 'owner@umkm.test',
            'password' => 'rahasia123',
        ]);

        $this->from('/login')->post('/login', [
            'email' => 'owner@umkm.test',
            'password' => 'salah1234',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_register_membuat_akun_owner_dan_restoran_serta_logout(): void
    {
        $this->post('/register', [
            'name' => 'Beni',
            'restaurant_name' => 'Ayam Geprek Mas Beni',
            'email' => 'beni.baru@umkm.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $user = User::where('email', 'beni.baru@umkm.test')->firstOrFail();
        $this->assertTrue(Restaurant::where('owner_id', $user->id)->where('name', 'Ayam Geprek Mas Beni')->exists());

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
}
