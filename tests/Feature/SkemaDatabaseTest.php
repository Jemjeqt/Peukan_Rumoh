<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\User;
use App\Models\Violation;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SkemaDatabaseTest extends TestCase
{
    use RefreshDatabase;

    private User $pembeli;
    private User $toko;
    private Product $produk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pembeli = User::factory()->create(['role' => 'pembeli', 'is_approved' => true]);
        $this->toko = User::factory()->create(['role' => 'pedagang', 'is_approved' => true]);
        $this->produk = Product::create([
            'user_id' => $this->toko->id,
            'name' => 'Cabai',
            'description' => 'Segar',
            'price' => 10000,
            'stock' => 5,
            'category' => 'Sayuran',
        ]);
    }

    public function test_checkout_web_menolak_metode_bayar_di_luar_daftar(): void
    {
        $this->pembeli->carts()->create(['product_id' => $this->produk->id, 'quantity' => 1]);

        $this->actingAs($this->pembeli)
            ->post(route('checkout.process'), ['shipping_address' => 'Alamat', 'phone' => '0800', 'payment_method' => 'simulasi'])
            ->assertSessionHasErrors('payment_method');
    }

    public function test_checkout_api_menolak_metode_bayar_di_luar_daftar(): void
    {
        $this->pembeli->carts()->create(['product_id' => $this->produk->id, 'quantity' => 1]);

        $this->actingAs($this->pembeli, 'sanctum')
            ->postJson('/api/orders', ['shipping_address' => 'Alamat', 'phone' => '0800', 'payment_method' => 'transfer'])
            ->assertUnprocessable();
    }

    public function test_pesanan_dari_keranjang_menyimpan_penjual(): void
    {
        $this->pembeli->carts()->create(['product_id' => $this->produk->id, 'quantity' => 1]);

        $order = Order::createFromCart($this->pembeli->id, ['payment_method' => 'cash'])->first();

        $this->assertSame($this->toko->id, $order->seller_id);
        $this->assertTrue($order->containsProductsOf($this->toko->id));
        $this->assertFalse($order->containsProductsOf($this->pembeli->id));
    }

    public function test_kolom_catatan_penolakan_return_menggantikan_catatan_admin(): void
    {
        $this->assertTrue(Schema::hasColumn('returns', 'rejection_notes'));
        $this->assertFalse(Schema::hasColumn('returns', 'admin_notes'));
    }

    public function test_pelanggaran_menyimpan_relasi_pesanan(): void
    {
        $order = Order::create(['user_id' => $this->pembeli->id, 'seller_id' => $this->toko->id, 'total' => 15000]);
        $pelanggaran = Violation::create(['user_id' => $this->toko->id, 'order_id' => $order->id, 'type' => 'pesanan_tidak_diproses']);

        $this->assertTrue($pelanggaran->order->is($order));
    }

    public function test_produk_tidak_bisa_memakai_kategori_yang_tidak_terdaftar(): void
    {
        $this->expectException(QueryException::class);

        $this->produk->update(['category' => 'TidakAda']);
    }

    public function test_nama_kategori_berubah_ikut_ke_produk(): void
    {
        Category::where('name', 'Sayuran')->update(['name' => 'Sayur Segar']);

        $this->assertSame('Sayur Segar', $this->produk->fresh()->category);
    }

    public function test_kategori_yang_masih_dipakai_tidak_bisa_dihapus(): void
    {
        $this->expectException(QueryException::class);

        Category::where('name', 'Sayuran')->delete();
    }

    public function test_satu_pesanan_hanya_boleh_punya_satu_return(): void
    {
        $order = Order::create(['user_id' => $this->pembeli->id, 'seller_id' => $this->toko->id, 'total' => 15000]);
        $permintaan = ['user_id' => $this->pembeli->id, 'order_id' => $order->id, 'reason' => 'Busuk'];
        ProductReturn::create($permintaan);

        $this->expectException(QueryException::class);

        ProductReturn::create($permintaan);
    }

    public function test_pembeli_yang_punya_pesanan_tidak_bisa_dihapus(): void
    {
        Order::create(['user_id' => $this->pembeli->id, 'seller_id' => $this->toko->id, 'total' => 15000]);

        $this->expectException(QueryException::class);

        $this->pembeli->delete();
    }

    public function test_deskripsi_dan_stok_produk_dibatasi(): void
    {
        $this->actingAs($this->toko, 'sanctum')
            ->postJson('/api/products', [
                'name' => 'Cabai',
                'description' => str_repeat('a', 5001),
                'price' => 1000,
                'stock' => 1000001,
                'category' => 'Sayuran',
            ])
            ->assertJsonValidationErrors(['description', 'stock']);
    }
}
