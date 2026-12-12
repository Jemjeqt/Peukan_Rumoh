<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiPedagangMobileTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_approved' => true]);
    }

    private function product(User $owner, array $attributes = []): Product
    {
        return Product::create($attributes + [
            'user_id' => $owner->id,
            'name' => 'Tomat',
            'description' => 'Tomat merah segar dari petani lokal.',
            'price' => 10000,
            'stock' => 8,
            'category' => 'Sayuran',
        ]);
    }

    public function test_dashboard_hanya_untuk_pedagang(): void
    {
        Sanctum::actingAs($this->user('pembeli'));

        $this->getJson('/api/pedagang/dashboard')->assertForbidden();
    }

    public function test_dashboard_memuat_ringkasan_pedagang(): void
    {
        $seller = $this->user('pedagang');
        $this->product($seller, ['stock' => 3]);
        Sanctum::actingAs($seller);

        $this->getJson('/api/pedagang/dashboard')
            ->assertOk()
            ->assertJsonPath('data.stats.total_products', 1)
            ->assertJsonPath('data.stats.low_stock', 1)
            ->assertJsonCount(7, 'data.daily_revenue')
            ->assertJsonCount(6, 'data.monthly_revenue');
    }

    public function test_dashboard_memuat_batas_penangguhan_hanya_saat_ditangguhkan(): void
    {
        $seller = $this->user('pedagang');
        Sanctum::actingAs($seller);

        $this->getJson('/api/pedagang/dashboard')->assertJsonPath('data.suspended_until', null);

        $seller->forceFill(['suspended_until' => now()->addDays(3)])->save();

        $this->getJson('/api/pedagang/dashboard')
            ->assertOk()
            ->assertJsonPath('data.suspended_until', $seller->fresh()->suspended_until->toJSON());
    }

    public function test_daftar_produk_hanya_milik_sendiri_dan_bisa_dicari(): void
    {
        $seller = $this->user('pedagang');
        $this->product($seller, ['name' => 'Tomat']);
        $this->product($seller, ['name' => 'Wortel']);
        $this->product($this->user('pedagang'), ['name' => 'Tomat orang lain']);
        Sanctum::actingAs($seller);

        $this->getJson('/api/pedagang/products')->assertOk()->assertJsonPath('data.total', 2);
        $this->getJson('/api/pedagang/products?search=Wortel')->assertJsonPath('data.total', 1);
    }

    public function test_detail_produk_orang_lain_ditolak(): void
    {
        $other = $this->product($this->user('pedagang'));
        Sanctum::actingAs($this->user('pedagang'));

        $this->getJson("/api/pedagang/products/{$other->id}")->assertForbidden();
    }

    public function test_ubah_produk_ditolak_jika_stok_berubah_sejak_form_dibuka(): void
    {
        $seller = $this->user('pedagang');
        $product = $this->product($seller, ['stock' => 8]);
        Sanctum::actingAs($seller);

        $this->putJson("/api/products/{$product->id}", ['stock' => 20, 'stock_awal' => 5])
            ->assertStatus(422)
            ->assertJsonValidationErrors('stock');

        $this->assertSame(8, $product->fresh()->stock);
    }

    public function test_ubah_produk_dengan_stok_awal_sama_tidak_menimpa_stok(): void
    {
        $seller = $this->user('pedagang');
        $product = $this->product($seller, ['stock' => 8]);
        Sanctum::actingAs($seller);

        $this->putJson("/api/products/{$product->id}", [
            'name' => 'Tomat Ceri',
            'stock' => 5,
            'stock_awal' => 5,
        ])->assertOk();

        $fresh = $product->fresh();
        $this->assertSame('Tomat Ceri', $fresh->name);
        $this->assertSame(8, $fresh->stock);
    }
}
