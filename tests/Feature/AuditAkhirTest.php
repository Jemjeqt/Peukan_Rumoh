<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditAkhirTest extends TestCase
{
    use RefreshDatabase;

    private User $pedagang;
    private User $pembeli;
    private User $kurir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pedagang = $this->user('pedagang');
        $this->pembeli = $this->user('pembeli');
        $this->kurir = $this->user('kurir');
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_approved' => true]);
    }

    private function product(array $attributes = []): Product
    {
        return Product::create($attributes + [
            'user_id' => $this->pedagang->id,
            'name' => 'Tomat',
            'description' => 'Tomat merah segar dari pasar pagi.',
            'price' => 10000,
            'stock' => 5,
            'category' => 'Sayuran',
        ]);
    }

    private function order(string $status, ?Product $product = null): Order
    {
        $product ??= $this->product();
        $order = Order::create([
            'user_id' => $this->pembeli->id, 'seller_id' => $product->user_id, 'kurir_id' => $this->kurir->id,
            'total' => 15000, 'shipping_cost' => 5000, 'status' => $status,
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name,
            'price' => 10000, 'quantity' => 1, 'subtotal' => 10000,
        ]);

        return $order;
    }

    private function returnFor(Order $order, string $status, string $type = 'refund'): ProductReturn
    {
        return ProductReturn::create([
            'user_id' => $this->pembeli->id, 'order_id' => $order->id,
            'reason' => 'Rusak', 'type' => $type, 'status' => $status,
        ]);
    }

    public function test_ulasan_tanpa_komentar_tersimpan_lewat_web(): void
    {
        $order = $this->order('completed');

        $this->actingAs($this->pembeli)
            ->post(route('pembeli.orders.review', $order), ['product_id' => $order->items->first()->product_id, 'rating' => 4])
            ->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', ['order_id' => $order->id, 'rating' => 4, 'comment' => null]);
    }

    public function test_ulasan_tanpa_komentar_tersimpan_lewat_api(): void
    {
        $order = $this->order('completed');

        $this->actingAs($this->pembeli, 'sanctum')
            ->postJson("/api/orders/{$order->id}/review", ['product_id' => $order->items->first()->product_id, 'rating' => 5])
            ->assertOk();
    }

    public function test_chat_tidak_membocorkan_pesanan_yang_tidak_melibatkan_pengirim(): void
    {
        $order = $this->order('paid');
        $orangLain = $this->user('pembeli');

        $this->actingAs($orangLain)
            ->get(route('chat.show', ['user' => $this->pembeli, 'order_id' => $order->id]))
            ->assertForbidden();

        $this->postJson(route('chat.send', $this->pembeli), ['body' => 'Halo', 'order_id' => $order->id])
            ->assertForbidden();

        $this->actingAs($this->pedagang)
            ->postJson(route('chat.send', $this->pembeli), ['body' => 'Halo', 'order_id' => 999999])
            ->assertJsonValidationErrors('order_id');
        $this->assertSame(0, Message::count());
    }

    public function test_pihak_pesanan_tetap_melihat_konteks_pesanan_di_chat(): void
    {
        $order = $this->order('paid');

        foreach ([[$this->pembeli, $this->pedagang], [$this->pedagang, $this->pembeli], [$this->kurir, $this->pembeli]] as [$saya, $lawan]) {
            $this->actingAs($saya)
                ->get(route('chat.show', ['user' => $lawan, 'order_id' => $order->id]))
                ->assertOk()->assertSee("Pesanan #{$order->id}");
        }
    }

    public function test_produk_ditahan_tidak_bisa_dibuka_pembeli(): void
    {
        $product = $this->product(['is_active' => false, 'rejection_reason' => 'mengandung kata terlarang']);

        $this->actingAs($this->pembeli)->get(route('shop.show', $product))->assertNotFound();
        $this->actingAs($this->pedagang)->get(route('shop.show', $product))->assertOk();
    }

    public function test_api_produk_membatasi_jumlah_per_halaman(): void
    {
        $this->getJson('/api/products?per_page=100000')->assertOk()->assertJsonPath('data.per_page', 100);
        $this->getJson('/api/products?per_page=-1')->assertOk()->assertJsonPath('data.per_page', 1);
    }

    public function test_nama_berkas_laporan_pdf_valid(): void
    {
        $this->pedagang->update(['store_name' => 'Toko Segar']);

        $header = $this->actingAs($this->pedagang)->get(route('pedagang.report.export'))
            ->assertOk()->headers->get('content-disposition');

        $this->assertStringContainsString('laporan_penjualan_toko_segar_', $header);
        $this->assertStringNotContainsString("''\"", $header);
    }

    public function test_kurir_membuka_daftar_pengiriman_lewat_ajax(): void
    {
        $this->actingAs($this->kurir)
            ->get(route('kurir.deliveries.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();
    }

    public function test_alur_refund_sampai_selesai(): void
    {
        Storage::fake('public');
        $order = $this->order('completed');
        $return = $this->returnFor($order, 'received');

        $this->actingAs($this->pedagang)
            ->post(route('pedagang.returns.send-refund', $return), ['refund_proof' => UploadedFile::fake()->image('bukti.jpg')])
            ->assertSessionHas('success');
        $this->assertSame('refund_sent', $return->fresh()->status);
        Storage::disk('public')->assertExists($return->fresh()->refund_proof);

        $this->actingAs($this->pembeli)
            ->post(route('pembeli.orders.confirm-refund', $order))->assertSessionHas('success');
        $this->assertSame('completed', $return->fresh()->status);
    }

    public function test_pedagang_menolak_return_dengan_alasan(): void
    {
        $return = $this->returnFor($this->order('completed'), 'pending');

        $this->actingAs($this->pedagang)
            ->post(route('pedagang.returns.reject', $return), [])->assertSessionHasErrors('rejection_notes');
        $this->post(route('pedagang.returns.reject', $return), ['rejection_notes' => 'Bukti kurang'])
            ->assertSessionHas('success');
        $this->assertSame('rejected', $return->fresh()->status);
    }

    public function test_pembayaran_gagal_membatalkan_pesanan_dan_mengembalikan_stok(): void
    {
        $product = $this->product(['stock' => 4]);
        $order = $this->order('pending', $product);

        $this->actingAs($this->pembeli)
            ->get(route('checkout.demo-pay', [$order, 'failed']))
            ->assertRedirect(route('pembeli.orders.show', $order));

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stock);
    }
}
