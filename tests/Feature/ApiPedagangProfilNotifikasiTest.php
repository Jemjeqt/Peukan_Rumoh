<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiPedagangProfilNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes + ['role' => $role, 'is_approved' => true]);
    }

    private function profil(array $changes = []): array
    {
        return $changes + [
            'name' => 'Segar',
            'email' => 'segar@email.com',
            'phone' => '0812',
            'address' => 'Pasar Induk',
            'store_name' => 'Toko Segar',
            'store_description' => 'Sayur segar',
        ];
    }

    public function test_pedagang_belum_aktif_bisa_melihat_dan_melengkapi_profil(): void
    {
        $seller = $this->user('pedagang', [
            'is_approved' => false,
            'phone' => null,
            'store_description' => null,
        ]);
        Sanctum::actingAs($seller);

        $this->getJson('/api/pedagang/dashboard')->assertForbidden();
        $this->getJson('/api/pedagang/profile')
            ->assertOk()
            ->assertJsonPath('data.is_approved', false)
            ->assertJsonFragment(['Nomor telepon']);

        $this->postJson('/api/pedagang/profile', $this->profil(['email' => $seller->email]))->assertOk();
        $this->assertTrue($seller->fresh()->is_approved);
    }

    public function test_profil_memuat_penangguhan_dan_riwayat_pelanggaran(): void
    {
        $seller = $this->user('pedagang');
        Sanctum::actingAs($seller);

        $this->getJson('/api/pedagang/profile')
            ->assertJsonPath('data.suspended_until', null)
            ->assertJsonPath('data.violations', []);

        $order = Order::create([
            'user_id' => $this->user('pembeli')->id,
            'seller_id' => $seller->id,
            'total' => 15000,
            'shipping_cost' => 5000,
            'status' => 'cancelled',
            'shipping_address' => 'Jalan Rahasia 7',
        ]);
        \App\Models\Violation::create(['user_id' => $seller->id, 'order_id' => $order->id, 'type' => 'pesanan_tidak_diproses']);
        $seller->forceFill(['suspended_until' => now()->addDays(3)])->save();

        $this->getJson('/api/pedagang/profile')
            ->assertOk()
            ->assertJsonPath('data.violations.0.type', 'pesanan_tidak_diproses')
            ->assertJsonPath('data.violations.0.order_id', $order->id)
            ->assertJsonPath('data.suspended_until', $seller->fresh()->suspended_until->toJSON());
    }

    public function test_profil_divalidasi_seperti_web(): void
    {
        $seller = $this->user('pedagang');
        $this->user('pembeli', ['email' => 'dipakai@email.com']);
        Sanctum::actingAs($seller);

        $this->postJson('/api/pedagang/profile', $this->profil(['store_name' => '']))
            ->assertStatus(422)->assertJsonValidationErrors('store_name');
        $this->postJson('/api/pedagang/profile', $this->profil(['email' => 'dipakai@email.com']))
            ->assertStatus(422)->assertJsonValidationErrors('email');
        $this->postJson('/api/pedagang/profile', $this->profil(['address' => str_repeat('a', 501)]))
            ->assertStatus(422)->assertJsonValidationErrors('address');
        $this->postJson('/api/pedagang/profile', $this->profil(['store_description' => str_repeat('a', 1001)]))
            ->assertStatus(422)->assertJsonValidationErrors('store_description');
    }

    public function test_logo_toko_maksimal_2mb_dan_logo_lama_dihapus(): void
    {
        Storage::fake('public');
        $seller = $this->user('pedagang', ['email' => 'segar@email.com']);
        Sanctum::actingAs($seller);

        $this->post('/api/pedagang/profile', $this->profil([
            'store_logo' => UploadedFile::fake()->image('besar.jpg')->size(2049),
        ]), ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('store_logo');

        $this->post('/api/pedagang/profile', $this->profil([
            'store_logo' => UploadedFile::fake()->image('logo1.jpg'),
        ]), ['Accept' => 'application/json'])->assertOk()->assertJsonStructure(['data' => ['store_logo_url']]);
        $lama = $seller->fresh()->store_logo;
        Storage::disk('public')->assertExists($lama);

        $this->post('/api/pedagang/profile', $this->profil([
            'store_logo' => UploadedFile::fake()->image('logo2.jpg'),
        ]), ['Accept' => 'application/json'])->assertOk();

        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($seller->fresh()->store_logo);
    }

    public function test_ganti_email_pada_akun_belum_aktif_mengulang_verifikasi(): void
    {
        $seller = $this->user('pedagang', ['is_approved' => false, 'email' => 'lama@email.com']);
        Sanctum::actingAs($seller);
        $this->assertTrue($seller->hasVerifiedEmail());

        $this->postJson('/api/pedagang/profile', $this->profil(['email' => 'baru@email.com']))->assertOk();

        $this->assertFalse($seller->fresh()->hasVerifiedEmail());
    }

    public function test_notifikasi_daftar_baca_dan_baca_semua(): void
    {
        $seller = $this->user('pedagang');
        $product = Product::create([
            'user_id' => $seller->id,
            'name' => 'Tomat',
            'description' => 'Tomat merah segar dari petani lokal.',
            'price' => 10000,
            'stock' => 5,
            'category' => 'Sayuran',
        ]);
        foreach ([1, 2] as $i) {
            $order = Order::create([
                'user_id' => $this->user('pembeli')->id,
                'seller_id' => $seller->id,
                'total' => 15000,
                'shipping_cost' => 5000,
                'status' => 'pending',
                'shipping_address' => 'Jalan 7',
            ]);
            $order->items()->create([
                'product_id' => $product->id, 'product_name' => 'Tomat',
                'price' => 10000, 'quantity' => 1, 'subtotal' => 10000,
            ]);
            $order->update(['status' => 'paid', 'paid_at' => now()]);
        }
        Sanctum::actingAs($seller);

        $response = $this->getJson('/api/pedagang/notifications')
            ->assertOk()
            ->assertJsonPath('unread_count', 2)
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.data.0.title', 'Pesanan baru')
            ->assertJsonPath('data.data.0.target.type', 'order');

        $first = $response->json('data.data.0.id');
        $this->postJson("/api/pedagang/notifications/{$first}/read")
            ->assertOk()->assertJsonPath('data.is_read', true);
        $this->getJson('/api/pedagang/notifications')->assertJsonPath('unread_count', 1);

        $this->postJson('/api/pedagang/notifications/read-all')->assertOk();
        $this->getJson('/api/pedagang/notifications')->assertJsonPath('unread_count', 0);
    }

    public function test_pedagang_diberi_tahu_saat_return_diajukan_dan_barang_diterima(): void
    {
        $seller = $this->user('pedagang');
        $buyer = $this->user('pembeli');
        $order = Order::create([
            'user_id' => $buyer->id,
            'seller_id' => $seller->id,
            'total' => 15000,
            'shipping_cost' => 5000,
            'status' => 'completed',
            'shipping_address' => 'Jalan 7',
            'phone' => '0812',
            'paid_at' => now(),
        ]);

        $return = \App\Models\ProductReturn::create([
            'user_id' => $buyer->id,
            'order_id' => $order->id,
            'reason' => 'Rusak',
            'type' => 'refund',
            'status' => 'pending',
        ]);
        $return->update(['status' => 'received']);
        $return->update(['status' => 'refund_sent']);

        Sanctum::actingAs($seller);
        $response = $this->getJson('/api/pedagang/notifications')->assertOk()->assertJsonPath('unread_count', 2);

        $daftar = collect($response->json('data.data'))->keyBy('title');
        $this->assertSame(['Barang return diterima', 'Permintaan return baru'], $daftar->keys()->sort()->values()->all());
        $this->assertSame(['type' => 'return', 'id' => $return->id], $daftar['Permintaan return baru']['target']);
    }

    public function test_notifikasi_orang_lain_menghasilkan_404(): void
    {
        $seller = $this->user('pedagang');
        $seller->notify(new \App\Notifications\TugasBaru('Pesanan baru', 'Pesanan #1', '/pedagang/orders/1'));
        $id = $seller->notifications()->sole()->id;
        Sanctum::actingAs($this->user('pedagang'));

        $this->postJson("/api/pedagang/notifications/{$id}/read")->assertNotFound();
    }
}
