<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiKeamananPedagangTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_produk_publik_tidak_membocorkan_data_pribadi_pedagang(): void
    {
        $pedagang = User::factory()->create([
            'role' => 'pedagang',
            'is_approved' => true,
            'phone' => '081234567890',
            'address' => 'Jl. Rahasia 1',
            'store_name' => 'Toko Segar',
        ]);
        $produk = Product::create([
            'user_id' => $pedagang->id,
            'name' => 'Tomat',
            'description' => 'Tomat merah segar dari petani lokal.',
            'price' => 10000,
            'stock' => 8,
            'category' => 'Sayuran',
            'image' => 'products/tomat.jpg',
        ]);

        foreach (['/api/products', "/api/products/{$produk->id}"] as $url) {
            $respons = $this->getJson($url)->assertOk();
            $this->assertStringContainsString('Toko Segar', $respons->getContent());
            $this->assertStringNotContainsString($pedagang->email, $respons->getContent());
            $this->assertStringNotContainsString('081234567890', $respons->getContent());
            $this->assertStringNotContainsString('Jl. Rahasia 1', $respons->getContent());
        }
    }

    public function test_ganti_password_mencabut_token_lain_tapi_token_aktif_tetap(): void
    {
        $pedagang = User::factory()->create(['role' => 'pedagang', 'is_approved' => true]);
        $pedagang->createToken('hp-lama');
        $aktif = $pedagang->createToken('hp-ini')->plainTextToken;

        $this->withToken($aktif)->putJson('/api/user/password', [
            'current_password' => 'password',
            'new_password' => 'passwordbaru1',
            'new_password_confirmation' => 'passwordbaru1',
        ])->assertOk();

        $this->assertSame(1, $pedagang->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->withToken($aktif)->getJson('/api/user')->assertOk();
    }

    public function test_pedagang_baru_tidak_mendapat_token_sebelum_aktif(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Toko Baru',
            'email' => 'baru@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'pedagang',
        ])->assertCreated()->assertJsonMissingPath('token');
    }

    public function test_password_register_minimal_delapan_karakter(): void
    {
        $this->postJson('/api/register', [
            'name' => 'A',
            'email' => 'a@example.com',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ])->assertJsonValidationErrors('password');
    }

    public function test_token_kedaluwarsa_diatur(): void
    {
        $this->assertGreaterThan(0, config('sanctum.expiration'));
    }

    public function test_ganti_email_pedagang_aktif_wajib_verifikasi_tapi_toko_tetap_aktif(): void
    {
        Notification::fake();
        $pedagang = User::factory()->create([
            'role' => 'pedagang',
            'is_approved' => true,
            'phone' => '08123',
            'address' => 'Jl. A',
            'store_name' => 'Toko A',
            'store_description' => 'Toko sayur segar',
        ]);
        Sanctum::actingAs($pedagang);

        $this->postJson('/api/pedagang/profile', [
            'name' => $pedagang->name,
            'email' => 'baru@example.com',
            'phone' => '08123',
            'address' => 'Jl. A',
            'store_name' => 'Toko A',
            'store_description' => 'Toko sayur segar',
        ])->assertOk();

        $pedagang->refresh();
        $this->assertSame('baru@example.com', $pedagang->email);
        $this->assertNull($pedagang->email_verified_at);
        $this->assertTrue($pedagang->is_approved);
        Notification::assertSentTo($pedagang, VerifyEmail::class);
        $this->getJson('/api/pedagang/dashboard')->assertOk();
    }
}
