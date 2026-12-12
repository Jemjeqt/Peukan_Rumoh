<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiPedagangPesananReturnTest extends TestCase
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
            'stock' => 5,
            'category' => 'Sayuran',
        ]);
    }

    private function order(Product $product, array $attributes = []): Order
    {
        $order = Order::create($attributes + [
            'user_id' => $this->user('pembeli')->id,
            'seller_id' => $product->user_id,
            'total' => 15000,
            'shipping_cost' => 5000,
            'status' => 'paid',
            'paid_at' => now(),
            'shipping_address' => 'Jalan Rahasia 7',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 10000,
            'quantity' => 1,
            'subtotal' => 10000,
        ]);

        return $order;
    }

    private function returnFor(Order $order, array $attributes): ProductReturn
    {
        return ProductReturn::create($attributes + [
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'reason' => 'Rusak',
            'type' => 'refund',
            'status' => 'pending',
        ]);
    }

    public function test_daftar_pesanan_hanya_milik_pedagang_dan_bisa_difilter(): void
    {
        $seller = $this->user('pedagang');
        $product = $this->product($seller);
        $this->order($product, ['status' => 'paid']);
        $this->order($product, ['status' => 'processing']);
        $this->order($product, ['status' => 'paid', 'paid_at' => null]);
        $this->order($this->product($this->user('pedagang')));
        Sanctum::actingAs($seller);

        $this->getJson('/api/pedagang/orders')->assertOk()->assertJsonPath('data.total', 2);
        $this->getJson('/api/pedagang/orders?status=processing')->assertJsonPath('data.total', 1);
    }

    public function test_detail_pesanan_orang_lain_ditolak(): void
    {
        $order = $this->order($this->product($this->user('pedagang')));
        Sanctum::actingAs($this->user('pedagang'));

        $this->getJson("/api/pedagang/orders/{$order->id}")->assertForbidden();
        $this->postJson("/api/pedagang/orders/{$order->id}/process")->assertForbidden();
    }

    public function test_detail_pesanan_memuat_rincian_dan_batas_waktu(): void
    {
        $seller = $this->user('pedagang');
        $order = $this->order($this->product($seller));
        Sanctum::actingAs($seller);

        $this->getJson("/api/pedagang/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.subtotal', 10000)
            ->assertJsonPath('data.shipping_cost', 5000)
            ->assertJsonPath('data.payment_method', $order->payment_method)
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.process_deadline', $order->paid_at->copy()->addHours(48)->toJSON());
    }

    public function test_proses_pesanan_hanya_dari_status_paid(): void
    {
        $seller = $this->user('pedagang');
        $paid = $this->order($this->product($seller));
        $done = $this->order($this->product($seller), ['status' => 'completed']);
        Sanctum::actingAs($seller);

        $this->postJson("/api/pedagang/orders/{$paid->id}/process")
            ->assertOk()
            ->assertJsonPath('data.status', 'processing');
        $this->postJson("/api/pedagang/orders/{$done->id}/process")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pesanan tidak dapat diproses');
    }

    public function test_siap_diambil_memilih_kurir_oleh_sistem(): void
    {
        $seller = $this->user('pedagang');
        $kurir = $this->user('kurir');
        $order = $this->order($this->product($seller), ['status' => 'processing', 'processed_at' => now()]);
        Sanctum::actingAs($seller);

        $this->postJson("/api/pedagang/orders/{$order->id}/ready-pickup")
            ->assertOk()
            ->assertJsonPath('data.status', 'ready_pickup');
        $this->assertSame($kurir->id, $order->fresh()->kurir_id);

        $this->getJson("/api/pedagang/orders/{$order->id}")
            ->assertJsonPath('data.kurir.id', $kurir->id)
            ->assertJsonPath('data.kurir.name', $kurir->name)
            ->assertJsonPath('data.kurir.phone', $kurir->phone)
            ->assertJsonPath('data.kurir_assigned_at', $order->fresh()->kurir_assigned_at->toJSON());

        $this->postJson("/api/pedagang/orders/{$order->id}/ready-pickup")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Status pesanan tidak valid');
    }

    public function test_daftar_return_hanya_milik_pedagang(): void
    {
        $seller = $this->user('pedagang');
        $this->returnFor($this->order($this->product($seller)), []);
        $this->returnFor($this->order($this->product($this->user('pedagang'))), []);
        Sanctum::actingAs($seller);

        $this->getJson('/api/pedagang/returns')->assertOk()->assertJsonPath('data.total', 1);
        $this->getJson('/api/pedagang/returns?status=rejected')->assertJsonPath('data.total', 0);
    }

    public function test_detail_return_menghitung_refund_termasuk_ongkir(): void
    {
        $seller = $this->user('pedagang');
        $return = $this->returnFor($this->order($this->product($seller)), []);
        Sanctum::actingAs($seller);

        $this->getJson("/api/pedagang/returns/{$return->id}")
            ->assertOk()
            ->assertJsonPath('data.refund_amount', 15000)
            ->assertJsonPath('data.buyer_email', $return->user->email)
            ->assertJsonPath('data.buyer_phone', $return->user->phone)
            ->assertJsonPath('data.shipping_address', 'Jalan Rahasia 7')
            ->assertJsonStructure(['data' => ['picked_up_at', 'replacement_delivered_at']])
            ->assertJsonCount(1, 'data.items');
    }

    public function test_return_orang_lain_ditolak(): void
    {
        $return = $this->returnFor($this->order($this->product($this->user('pedagang'))), []);
        Sanctum::actingAs($this->user('pedagang'));

        $this->getJson("/api/pedagang/returns/{$return->id}")->assertForbidden();
        $this->postJson("/api/pedagang/returns/{$return->id}/approve")->assertForbidden();
    }

    public function test_setujui_return_hanya_saat_pending(): void
    {
        $seller = $this->user('pedagang');
        $this->user('kurir');
        $pending = $this->returnFor($this->order($this->product($seller)), []);
        $received = $this->returnFor($this->order($this->product($seller)), ['status' => 'received']);
        Sanctum::actingAs($seller);

        $this->postJson("/api/pedagang/returns/{$pending->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'pickup');
        $this->postJson("/api/pedagang/returns/{$received->id}/approve")->assertStatus(422);
    }

    public function test_tolak_return_wajib_alasan_maksimal_500(): void
    {
        $seller = $this->user('pedagang');
        $return = $this->returnFor($this->order($this->product($seller)), []);
        Sanctum::actingAs($seller);

        $this->postJson("/api/pedagang/returns/{$return->id}/reject", [])
            ->assertStatus(422)->assertJsonValidationErrors('rejection_notes');
        $this->postJson("/api/pedagang/returns/{$return->id}/reject", ['rejection_notes' => str_repeat('a', 501)])
            ->assertStatus(422);
        $this->postJson("/api/pedagang/returns/{$return->id}/reject", ['rejection_notes' => 'Barang sudah dipakai'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_notes', 'Barang sudah dipakai');
    }

    public function test_kirim_pengganti_mengurangi_stok_atau_ditolak_jika_kurang(): void
    {
        $seller = $this->user('pedagang');
        $this->user('kurir');
        $cukup = $this->product($seller, ['stock' => 3]);
        $kurang = $this->product($seller, ['stock' => 0]);
        $returnCukup = $this->returnFor($this->order($cukup), ['type' => 'replacement', 'status' => 'received']);
        $returnKurang = $this->returnFor($this->order($kurang), ['type' => 'replacement', 'status' => 'received']);
        Sanctum::actingAs($seller);

        $this->postJson("/api/pedagang/returns/{$returnKurang->id}/send-replacement")
            ->assertStatus(422)->assertJsonValidationErrors('stock');
        $this->assertSame('received', $returnKurang->fresh()->status);

        $this->postJson("/api/pedagang/returns/{$returnCukup->id}/send-replacement")
            ->assertOk()
            ->assertJsonPath('data.status', 'replacement_shipping');
        $this->assertSame(2, $cukup->fresh()->stock);
    }

    public function test_kirim_bukti_refund_memvalidasi_gambar_dan_jenis(): void
    {
        Storage::fake('public');
        $seller = $this->user('pedagang');
        $refund = $this->returnFor($this->order($this->product($seller)), ['status' => 'received']);
        $pengganti = $this->returnFor($this->order($this->product($seller)), ['type' => 'replacement', 'status' => 'received']);
        Sanctum::actingAs($seller);

        $this->postJson("/api/pedagang/returns/{$refund->id}/send-refund", [])
            ->assertStatus(422)->assertJsonValidationErrors('refund_proof');
        $this->postJson("/api/pedagang/returns/{$refund->id}/send-refund", [
            'refund_proof' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
        ])->assertStatus(422);
        $this->postJson("/api/pedagang/returns/{$pengganti->id}/send-refund", [
            'refund_proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertStatus(422);

        $this->postJson("/api/pedagang/returns/{$refund->id}/send-refund", [
            'refund_proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertOk()->assertJsonPath('data.status', 'refund_sent');
        Storage::disk('public')->assertExists($refund->fresh()->refund_proof);
    }
}
