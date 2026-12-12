<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiPedagangUlasanTransaksiTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_approved' => true]);
    }

    private function product(User $owner, string $name = 'Tomat'): Product
    {
        return Product::create([
            'user_id' => $owner->id,
            'name' => $name,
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
            'status' => 'completed',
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

    private function review(Product $product, int $rating, array $attributes = []): Review
    {
        $order = $this->order($product);

        return Review::create($attributes + [
            'user_id' => $order->user_id,
            'product_id' => $product->id,
            'order_id' => $order->id,
            'rating' => $rating,
            'comment' => 'Barangnya bagus sekali',
        ]);
    }

    public function test_ulasan_memuat_ringkasan_dan_hanya_milik_pedagang(): void
    {
        $seller = $this->user('pedagang');
        $tomat = $this->product($seller);
        $wortel = $this->product($seller, 'Wortel');
        $this->review($tomat, 5);
        $this->review($tomat, 3);
        $this->review($wortel, 5);
        $this->review($this->product($this->user('pedagang')), 1);
        Sanctum::actingAs($seller);

        $this->getJson('/api/pedagang/reviews')
            ->assertOk()
            ->assertJsonPath('stats.total', 3)
            ->assertJsonPath('stats.per_rating.5', 2)
            ->assertJsonPath('stats.per_rating.3', 1)
            ->assertJsonPath('stats.per_rating.1', 0)
            ->assertJsonPath('data.total', 3)
            ->assertJsonCount(2, 'products');
        $this->assertEqualsWithDelta(4.33, $this->getJson('/api/pedagang/reviews')->json('stats.average'), 0.01);
    }

    public function test_ulasan_bisa_difilter_rating_dan_produk(): void
    {
        $seller = $this->user('pedagang');
        $tomat = $this->product($seller);
        $wortel = $this->product($seller, 'Wortel');
        $this->review($tomat, 5);
        $this->review($wortel, 5);
        $this->review($wortel, 2);
        Sanctum::actingAs($seller);

        $this->getJson('/api/pedagang/reviews?rating=5')->assertJsonPath('data.total', 2);
        $this->getJson("/api/pedagang/reviews?product_id={$wortel->id}")->assertJsonPath('data.total', 2);
        $this->getJson("/api/pedagang/reviews?product_id={$wortel->id}&rating=2")->assertJsonPath('data.total', 1);
    }

    public function test_balasan_wajib_diisi_maksimal_500_dan_bisa_diubah(): void
    {
        $seller = $this->user('pedagang');
        $review = $this->review($this->product($seller), 4);
        Sanctum::actingAs($seller);

        $this->postJson("/api/pedagang/reviews/{$review->id}/reply", [])
            ->assertStatus(422)->assertJsonValidationErrors('reply');
        $this->postJson("/api/pedagang/reviews/{$review->id}/reply", ['reply' => str_repeat('a', 501)])
            ->assertStatus(422);

        $this->postJson("/api/pedagang/reviews/{$review->id}/reply", ['reply' => 'Terima kasih'])
            ->assertOk()->assertJsonPath('data.reply', 'Terima kasih');
        $this->postJson("/api/pedagang/reviews/{$review->id}/reply", ['reply' => 'Terima kasih kembali'])
            ->assertOk();

        $fresh = $review->fresh();
        $this->assertSame('Terima kasih kembali', $fresh->reply);
        $this->assertNotNull($fresh->replied_at);
    }

    public function test_balas_ulasan_produk_orang_lain_ditolak(): void
    {
        $review = $this->review($this->product($this->user('pedagang')), 4);
        Sanctum::actingAs($this->user('pedagang'));

        $this->postJson("/api/pedagang/reviews/{$review->id}/reply", ['reply' => 'Halo'])->assertForbidden();
        $this->assertNull($review->fresh()->reply);
    }

    public function test_transaksi_menghitung_pendapatan_tanpa_ongkir_dan_tanpa_refund(): void
    {
        $seller = $this->user('pedagang');
        $product = $this->product($seller);
        $this->order($product);
        $this->order($product);
        $this->order($product, ['status' => 'cancelled']);
        $this->order($product, ['paid_at' => null, 'status' => 'pending']);
        $refunded = $this->order($product);
        ProductReturn::create([
            'user_id' => $refunded->user_id,
            'order_id' => $refunded->id,
            'reason' => 'Rusak',
            'type' => 'refund',
            'status' => 'completed',
        ]);
        $this->order($this->product($this->user('pedagang')));
        Sanctum::actingAs($seller);

        $response = $this->getJson('/api/pedagang/transactions')->assertOk();

        $response->assertJsonPath('count', 2)->assertJsonPath('total', 20000)
            ->assertJsonPath('data.total', 3);
        $flags = collect($response->json('data.data'))->pluck('refunded')->sort()->values()->all();
        $this->assertSame([false, false, true], $flags);
        $this->assertSame(10000.0, (float) $response->json('data.data.0.amount'));
    }

    public function test_transaksi_difilter_bulan_dan_format_divalidasi(): void
    {
        $seller = $this->user('pedagang');
        $product = $this->product($seller);
        $this->order($product, ['paid_at' => '2026-11-15 10:00:00']);
        $this->order($product, ['paid_at' => '2026-12-02 10:00:00']);
        Sanctum::actingAs($seller);

        $this->getJson('/api/pedagang/transactions?bulan=2026-11')->assertJsonPath('count', 1);
        $this->getJson('/api/pedagang/transactions?bulan=2026-02')->assertJsonPath('count', 0);
        $this->getJson('/api/pedagang/transactions?bulan=november')->assertStatus(422);
    }
}
