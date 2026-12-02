<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\Review;
use App\Models\User;
use App\Models\Violation;
use App\Support\Pemantau;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PemantauanTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes + ['role' => $role, 'is_approved' => true]);
    }

    private function product(User $owner, array $attributes = []): Product
    {
        return Product::create($attributes + [
            'user_id' => $owner->id,
            'name' => 'Tomat',
            'description' => 'Tomat merah segar dari petani lokal.',
            'price' => 10000,
            'stock' => 5,
            'category' => 'Sayuran',
            'image' => 'https://contoh.test/tomat.jpg',
        ]);
    }

    private function order(User $seller, array $attributes): Order
    {
        $product = $this->product($seller);
        $order = Order::create($attributes + ['user_id' => $this->user('pembeli')->id, 'seller_id' => $product->user_id, 'total' => 15000]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 10000,
            'quantity' => 1,
            'subtotal' => 10000,
        ]);

        return $order;
    }

    public function test_pedagang_aktif_setelah_verifikasi_email_dan_data_lengkap(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Baru',
            'email' => 'baru@uji.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'pedagang',
            'phone' => '0800',
            'address' => 'Pasar',
            'store_name' => 'Toko Baru',
            'store_description' => 'Sayur',
        ])->assertRedirect(route('profile.index'));

        $user = User::firstWhere('email', 'baru@uji.test');
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertFalse($user->is_approved);
        $this->get(route('pedagang.dashboard'))->assertRedirect(route('profile.index'));

        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]))->assertRedirect(route('profile.index'));

        $this->assertTrue($user->fresh()->is_approved);
        $this->actingAs($user->fresh())->get(route('pedagang.dashboard'))->assertOk();
    }

    public function test_kurir_belum_lengkap_aktif_setelah_melengkapi_profil(): void
    {
        $kurir = $this->user('kurir', ['is_approved' => false]);
        $this->assertSame(['Nomor telepon', 'Alamat'], Pemantau::missingRequirements($kurir));

        $this->actingAs($kurir)->post(route('profile.update'), [
            'name' => $kurir->name,
            'email' => $kurir->email,
            'phone' => '0800',
            'address' => 'Bandung',
        ]);

        $this->assertTrue($kurir->fresh()->is_approved);
    }

    public function test_link_verifikasi_tanpa_tanda_tangan_ditolak(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'kurir', 'is_approved' => false]);

        $this->actingAs($user)->get("/email/verify/{$user->id}/" . sha1($user->email))->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_produk_melanggar_ditahan_lalu_aktif_setelah_diperbaiki(): void
    {
        $pedagang = $this->user('pedagang');
        $product = $this->product($pedagang, ['description' => 'Ganja', 'image' => null]);

        Pemantau::reviewProduct($product);

        $this->assertFalse($product->fresh()->is_active);
        foreach (['foto', 'deskripsi', 'ganja'] as $reason) {
            $this->assertStringContainsString($reason, $product->fresh()->rejection_reason);
        }

        $product->update(['image' => 'a.jpg', 'description' => 'Bayam segar dari petani lokal.']);
        Pemantau::reviewProduct($product);

        $this->assertTrue($product->fresh()->is_active);
        $this->assertNull($product->fresh()->rejection_reason);
    }

    public function test_produk_baru_lewat_api_ditahan_selama_belum_berfoto(): void
    {
        $this->actingAs($this->user('pedagang'), 'sanctum')->postJson('/api/products', [
            'name' => 'Bayam',
            'description' => 'Bayam segar dari petani lokal.',
            'price' => 5000,
            'stock' => 3,
            'category' => 'Sayuran',
        ])->assertCreated()->assertJsonPath('data.is_active', false);
    }

    public function test_rating_buruk_menangguhkan_toko_dan_menyembunyikan_produk(): void
    {
        $pedagang = $this->user('pedagang');
        $product = $this->product($pedagang);

        for ($i = 0; $i < 10; $i++) {
            $order = $this->order($pedagang, ['status' => 'completed']);
            Review::create(['user_id' => $order->user_id, 'order_id' => $order->id, 'product_id' => $product->id, 'rating' => 2]);

            if ($i === 8) {
                Pemantau::checkRating($pedagang);
                $this->assertFalse($pedagang->fresh()->isSuspended());
            }
        }
        Pemantau::checkRating($pedagang);

        $this->assertTrue($pedagang->fresh()->isSuspended());
        $this->assertSame(0, Product::active()->count());
        $this->assertFalse($product->fresh()->isSellable());

        $this->travel(8)->days();
        Pemantau::checkRating($pedagang->fresh());
        $this->assertFalse($pedagang->fresh()->isSuspended());
        $this->assertTrue($product->fresh()->isSellable());
    }

    public function test_pesanan_belum_dibayar_dibatalkan_dan_stok_kembali_sekali(): void
    {
        $order = $this->order($this->user('pedagang'), ['status' => 'pending']);
        $product = $order->items->first()->product;

        $this->travel(23)->hours();
        Pemantau::run();
        $this->assertSame('pending', $order->fresh()->status);

        $this->travel(2)->hours();
        Pemantau::run();
        Pemantau::run();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(6, $product->fresh()->stock);
    }

    public function test_tiga_pesanan_tidak_diproses_menangguhkan_pedagang(): void
    {
        $pedagang = $this->user('pedagang');
        foreach (range(1, 3) as $i) {
            $this->order($pedagang, ['status' => 'paid', 'paid_at' => now()]);
        }

        $this->travel(49)->hours();
        Pemantau::run();

        $this->assertSame(3, Order::where('status', 'cancelled')->count());
        $this->assertSame(3, Violation::where('user_id', $pedagang->id)->count());
        $this->assertTrue($pedagang->fresh()->isSuspended());
    }

    public function test_pesanan_diterima_selesai_otomatis(): void
    {
        $order = $this->order($this->user('pedagang'), ['status' => 'delivered', 'delivered_at' => now()]);

        $this->travel(4)->days();
        Pemantau::run();

        $this->assertSame('completed', $order->fresh()->status);
    }

    public function test_return_tanpa_respons_disetujui_dan_diberi_kurir(): void
    {
        $kurir = $this->user('kurir');
        $order = $this->order($this->user('pedagang'), ['status' => 'completed']);
        $return = ProductReturn::create([
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'reason' => 'Rusak',
            'type' => 'refund',
            'status' => 'pending',
        ]);

        $this->travel(4)->days();
        Pemantau::run();

        $this->assertSame('pickup', $return->fresh()->status);
        $this->assertSame($kurir->id, $return->fresh()->kurir_id);
    }

    public function test_kurir_dipilih_dari_tugas_paling_sedikit_yang_tidak_ditangguhkan(): void
    {
        $busy = $this->user('kurir');
        $this->user('kurir', ['is_approved' => false]);
        $this->user('kurir')->forceFill(['suspended_until' => now()->addDay()])->save();
        $free = $this->user('kurir');
        $this->order($this->user('pedagang'), ['status' => 'shipped', 'kurir_id' => $busy->id]);

        $this->assertSame($free->id, Pemantau::pickKurir()->id);
    }

    public function test_pengiriman_tidak_diambil_dialihkan_dan_dicatat(): void
    {
        $idle = $this->user('kurir');
        $order = $this->order($this->user('pedagang'), [
            'status' => 'ready_pickup',
            'kurir_id' => $idle->id,
            'kurir_assigned_at' => now(),
        ]);
        $other = $this->user('kurir');

        $this->travel(25)->hours();
        Pemantau::run();
        Pemantau::run();

        $this->assertSame($other->id, $order->fresh()->kurir_id);
        $this->assertSame(1, Violation::where('user_id', $idle->id)->count());
    }

    public function test_tugas_tanpa_kurir_diisi_saat_kurir_tersedia(): void
    {
        $order = $this->order($this->user('pedagang'), ['status' => 'ready_pickup']);

        Pemantau::run();
        $this->assertNull($order->fresh()->kurir_id);

        $kurir = $this->user('kurir');
        $this->artisan('pemantauan:jalankan')->assertSuccessful();

        $this->assertSame($kurir->id, $order->fresh()->kurir_id);
    }
}
