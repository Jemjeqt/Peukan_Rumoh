<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PedagangDuaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeamananTest extends TestCase
{
    use RefreshDatabase;

    private function attempt(string $url, string $password, string $email = 'korban@uji.test')
    {
        return $this->postJson($url, ['email' => $email, 'password' => $password]);
    }

    public function test_login_web_diblokir_setelah_lima_kali_gagal(): void
    {
        User::factory()->create(['email' => 'korban@uji.test', 'role' => 'pembeli', 'is_approved' => true]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'korban@uji.test', 'password' => 'salah']);
        }

        $this->post('/login', ['email' => 'KORBAN@uji.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/login', ['email' => 'korban@uji.test', 'password' => 'password']);
        $this->assertAuthenticated();
    }

    public function test_login_api_diblokir_setelah_lima_kali_gagal(): void
    {
        User::factory()->create(['email' => 'korban@uji.test', 'role' => 'pembeli', 'is_approved' => true]);

        for ($i = 0; $i < 5; $i++) {
            $this->attempt('/api/login', 'salah')->assertUnprocessable();
        }

        $this->attempt('/api/login', 'password')->assertStatus(429)->assertJsonMissingPath('token');
    }

    public function test_login_berhasil_tidak_dihitung(): void
    {
        User::factory()->create(['email' => 'korban@uji.test', 'role' => 'pembeli', 'is_approved' => true]);

        for ($i = 0; $i < 10; $i++) {
            $this->attempt('/api/login', 'password')->assertOk();
        }
    }

    public function test_satu_ip_dibatasi_saat_mencoba_banyak_email(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->attempt('/api/login', 'salah', "orang$i@uji.test")->assertUnprocessable();
        }

        $this->attempt('/api/login', 'salah', 'lain@uji.test')->assertStatus(429);
    }

    public function test_akun_demo_tidak_dibuat_di_produksi(): void
    {
        $this->app['env'] = 'production';

        foreach ([DatabaseSeeder::class, PedagangDuaSeeder::class] as $seeder) {
            $this->app->make($seeder)->run();
        }

        $this->assertSame(0, User::count());
    }
}
