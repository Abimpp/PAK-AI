<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_dan_cuanjujur_mengarahkan_ke_login_saat_belum_masuk(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/cuanjujur')->assertRedirect('/login');
    }

    public function test_halaman_login_dan_register_dapat_diakses(): void
    {
        $this->get('/login')->assertStatus(200)->assertSee('Masuk ke CuanJujur');
        $this->get('/register')->assertStatus(200)->assertSee('Daftar Akun CuanJujur');
    }

    public function test_login_berhasil_mengarahkan_ke_cuanjujur(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@umkm.test',
            'password' => 'rahasia123',
        ]);

        $this->post('/login', [
            'email' => 'owner@umkm.test',
            'password' => 'rahasia123',
        ])->assertRedirect('/cuanjujur');

        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertRedirect('/cuanjujur');
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        User::factory()->create([
            'email' => 'owner@umkm.test',
            'password' => 'rahasia123',
        ]);

        $this->from('/login')->post('/login', [
            'email' => 'owner@umkm.test',
            'password' => 'salah',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_register_dan_logout(): void
    {
        $this->post('/register', [
            'name' => 'Warung Maju',
            'email' => 'warung@umkm.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/cuanjujur');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'warung@umkm.test', 'name' => 'Warung Maju']);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
}
