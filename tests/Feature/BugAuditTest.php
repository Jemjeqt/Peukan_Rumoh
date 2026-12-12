<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BugAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $pedagang;
    private User $pedagangLain;
    private User $pembeli;
    private User $kurir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pedagang = $this->user('pedagang');
        $this->pedagangLain = $this->user('pedagang');
        $this->pembeli = $this->user('pembeli');
        $this->kurir = $this->user('kurir');
    }

    private function user(string $role, bool $approved = true): User
    {
        return User::factory()->create(['role' => $role, 'is_approved' => $approved]);
    }

    private function product(array $attributes = []): Product
    {
        return Product::create($attributes + [
            'user_id' => $this->pedagang->id,
            'name' => 'Tomat',
            'description' => 'Segar',
            'price' => 10000,
            'stock' => 5,
            'category' => 'Sayuran',
        ]);
    }

    private function order(string $status, ?Product $product = null): Order
    {
        $product ??= $this->product();
        $order = Order::create(['user_id' => $this->pembeli->id, 'seller_id' => $product->user_id, 'total' => 25000, 'status' => $status, 'paid_at' => in_array($status, ['pending', 'cancelled']) ? null : now()]);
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

    private function productReturn(string $status = 'pending', string $type = 'refund'): ProductReturn
    {
        return ProductReturn::create([
            'user_id' => $this->pembeli->id,
            'order_id' => $this->order('completed')->id,
            'reason' => 'Rusak',
            'type' => $type,
            'status' => $status,
        ]);
    }

    private function productInput(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Bayam',
            'description' => 'Segar',
            'price' => 5000,
            'stock' => 3,
            'category' => 'Sayuran',
        ];
    }

    private function registration(string $role): array
    {
        return [
            'name' => 'Baru',
            'email' => 'baru@uji.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => $role,
        ];
    }

    public function test_pedagang_lain_tidak_bisa_mengubah_pesanan(): void
    {
        $order = $this->order('paid');

        $this->actingAs($this->pedagangLain)->post(route('pedagang.orders.process', $order))->assertForbidden();
        $this->actingAs($this->pedagangLain)
            ->post(route('pedagang.orders.ready-pickup', $order), ['kurir_id' => $this->kurir->id])
            ->assertForbidden();

        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_pemilik_produk_bisa_memproses_pesanan_sampai_siap_diambil(): void
    {
        $order = $this->order('paid');

        $this->actingAs($this->pedagang)->post(route('pedagang.orders.process', $order));
        $this->actingAs($this->pedagang)
            ->post(route('pedagang.orders.ready-pickup', $order));

        $this->assertSame('ready_pickup', $order->fresh()->status);
        $this->assertSame($this->kurir->id, $order->fresh()->kurir_id);
    }

    public function test_pedagang_lain_tidak_bisa_mengakses_return(): void
    {
        $return = $this->productReturn();
        $this->actingAs($this->pedagangLain);

        $this->get(route('pedagang.returns.show', $return))->assertForbidden();
        foreach (['approve', 'reject', 'send-replacement', 'send-refund'] as $action) {
            $this->post(route("pedagang.returns.$action", $return))->assertForbidden();
        }

        $this->assertSame('pending', $return->fresh()->status);
    }

    public function test_pemilik_bisa_menyetujui_return(): void
    {
        $return = $this->productReturn();

        $this->actingAs($this->pedagang)->get(route('pedagang.returns.show', $return))->assertOk();
        $this->post(route('pedagang.returns.approve', $return));

        $this->assertSame('pickup', $return->fresh()->status);
        $this->assertSame($this->kurir->id, $return->fresh()->kurir_id);
    }

    public function test_produk_yang_pernah_dipesan_tidak_terhapus(): void
    {
        $product = $this->product();
        $this->order('completed', $product);

        $this->actingAs($this->pedagang)->delete(route('pedagang.products.destroy', $product))
            ->assertSessionHas('error');
        $this->actingAs($this->pedagang, 'sanctum')->deleteJson("/api/products/{$product->id}")
            ->assertUnprocessable();

        $this->assertModelExists($product);
        $this->assertSame(1, OrderItem::count());
    }

    public function test_produk_tanpa_pesanan_bisa_dihapus(): void
    {
        $product = $this->product();

        $this->actingAs($this->pedagang)->delete(route('pedagang.products.destroy', $product));

        $this->assertModelMissing($product);
    }

    public function test_api_menolak_pedagang_belum_disetujui(): void
    {
        $this->postJson('/api/register', $this->registration('pedagang'))
            ->assertCreated()
            ->assertJsonPath('user.is_approved', false);

        $this->actingAs($this->user('pedagang', false), 'sanctum')
            ->post('/api/products', $this->productInput())
            ->assertForbidden();

        $this->assertSame(0, Product::count());
    }

    public function test_api_pembeli_tetap_mendapat_token(): void
    {
        $this->postJson('/api/register', $this->registration('pembeli'))
            ->assertCreated()
            ->assertJsonStructure(['token']);
    }

    public function test_harga_dan_kategori_produk_divalidasi(): void
    {
        $input = $this->productInput(['price' => 1000000000, 'category' => 'TidakAda']);

        $this->actingAs($this->pedagang)->post(route('pedagang.products.store'), $input)
            ->assertSessionHasErrors(['price', 'category']);
        $this->actingAs($this->pedagang, 'sanctum')->postJson('/api/products', $input)
            ->assertJsonValidationErrors(['price', 'category']);

        $this->actingAs($this->pedagang, 'web')->post(route('pedagang.products.store'), $this->productInput())
            ->assertRedirect(route('pedagang.products.index'));
        $this->assertSame(1, Product::count());
    }

    public function test_pesan_akun_belum_aktif_tampil(): void
    {
        $this->followingRedirects()->post('/register', $this->registration('pedagang'))
            ->assertSee('Akun belum aktif');
    }

    public function test_pesan_akses_ditolak_tampil(): void
    {
        $this->actingAs($this->pembeli)->followingRedirects()->get(route('pedagang.dashboard'))
            ->assertSee('Akses ditolak');
    }

    public function test_laporan_hanya_memuat_pesanan_terbayar(): void
    {
        $paid = $this->order('paid');
        $this->order('pending');
        $this->order('cancelled');

        $items = collect();
        view()->composer('pedagang.reports.sales', function ($view) use (&$items) {
            $items = $view->getData()['orderItems'];
        });

        $this->actingAs($this->pedagang)->get(route('pedagang.report.export'))->assertOk();

        $this->assertSame([$paid->id], $items->pluck('order_id')->all());
    }

    public function test_stok_kurang_saat_checkout_tidak_membuat_pesanan(): void
    {
        $product = $this->product(['stock' => 1]);
        $this->pembeli->carts()->create(['product_id' => $product->id, 'quantity' => 2]);

        $this->actingAs($this->pembeli)
            ->post(route('checkout.process'), ['shipping_address' => 'Alamat', 'phone' => '0800', 'payment_method' => 'cash'])
            ->assertSessionHasErrors('stock');

        $this->assertSame(0, Order::count());
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_simulasi_pembayaran_tidak_mengubah_pesanan_yang_sudah_diproses(): void
    {
        $product = $this->product();
        $order = $this->order('shipped', $product);

        $this->actingAs($this->pembeli)->get(route('checkout.demo-pay', [$order, 'failed']));

        $this->assertSame('shipped', $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_total_pesanan_api_sudah_termasuk_biaya(): void
    {
        $product = $this->product();
        $this->pembeli->carts()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($this->pembeli, 'sanctum')->postJson('/api/orders', [
            'shipping_address' => 'Alamat',
            'phone' => '0800',
            'payment_method' => 'cash',
        ])->assertCreated();

        $order = Order::first();
        $this->assertEquals(15000, $order->total);
        $this->actingAs($this->pembeli, 'web')->get(route('pembeli.orders.show', $order))
            ->assertSee('15.000')
            ->assertDontSee('25.000');
    }

    public function test_kurir_lain_tidak_bisa_melihat_return(): void
    {
        $return = $this->productReturn('pickup');
        $return->update(['kurir_id' => $this->kurir->id]);

        $this->actingAs($this->user('kurir'))->get(route('kurir.returns.show', $return))->assertForbidden();
        $this->actingAs($this->kurir)->get(route('kurir.returns.show', $return))->assertOk();
    }

    public function test_return_kedua_untuk_pesanan_sama_ditolak(): void
    {
        Storage::fake('public');
        $return = $this->productReturn();

        $this->actingAs($this->pembeli)->post(route('pembeli.orders.return.store', $return->order), [
            'reason' => 'Lagi',
            'type' => 'refund',
            'evidence' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHas('error');

        $this->assertSame(1, ProductReturn::count());
    }
}
