<?php

namespace Tests\Feature;

use App\Http\Controllers\Pedagang\OrderController;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\Review;
use App\Models\User;
use App\Models\Violation;
use App\Notifications\TugasBaru;
use App\Support\Pemantau;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ModulPedagangTest extends TestCase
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

    private function order(Product $product, array $attributes = [], int $lines = 1): Order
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

        for ($i = 0; $i < $lines; $i++) {
            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'price' => 10000,
                'quantity' => 1,
                'subtotal' => 10000,
            ]);
        }

        return $order;
    }

    private function productForm(Product $product, array $changes = []): array
    {
        return $changes + [
            'name' => $product->name,
            'description' => $product->description,
            'price' => $product->price,
            'stock' => $product->stock,
            'category' => $product->category,
        ];
    }

    private function returnFor(Order $order, array $attributes): ProductReturn
    {
        return ProductReturn::create($attributes + [
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'reason' => 'Rusak',
        ]);
    }

    private function dashboard(User $seller)
    {
        return $this->actingAs($seller)->get(route('pedagang.dashboard'))->assertOk();
    }

    public function test_halaman_detail_dan_form_produk_punya_tombol_kembali(): void
    {
        $seller = $this->user('pedagang');
        $product = $this->product($seller);

        $this->actingAs($seller)->get(route('pedagang.products.show', $product))
            ->assertOk()
            ->assertSee('href="'.route('pedagang.products.index').'" class="back"', false);
        $this->actingAs($seller)->get(route('pedagang.products.create'))
            ->assertOk()
            ->assertSee('href="'.route('pedagang.products.index').'" class="back"', false);
        $this->actingAs($seller)->get(route('pedagang.products.edit', $product))
            ->assertOk()
            ->assertSee('href="'.route('pedagang.products.show', $product).'" class="back"', false);
    }

    public function test_b1_grafik_enam_bulan_berurutan_pada_tanggal_31(): void
    {
        $this->travelTo('2026-12-31 10:00:00');

        $months = array_column($this->dashboard($this->user('pedagang'))->viewData('monthlyRevenue'), 'month');

        $this->assertCount(6, array_unique($months));
        $this->assertSame(
            collect(range(7, 12))->map(fn($m) => now()->setDate(2026, $m, 1)->translatedFormat('M Y'))->all(),
            $months,
        );
    }

    public function test_b2_jumlah_tugas_tidak_mentok_di_lima(): void
    {
        $seller = $this->user('pedagang');
        $product = $this->product($seller);
        foreach (range(1, 8) as $i) {
            $this->order($product, ['status' => 'paid']);
        }

        $this->dashboard($seller)->assertSee('8 hal menunggumu.');
    }

    public function test_b3_pesanan_diproses_batal_24_jam_setelah_mulai_diproses(): void
    {
        $seller = $this->user('pedagang');
        $product = $this->product($seller);
        $order = $this->order($product, ['status' => 'paid', 'paid_at' => now()->subHours(40)]);
        $this->actingAs($seller)->post(route('pedagang.orders.process', $order));

        $this->travel(23)->hours();
        Pemantau::run();
        $this->assertSame('processing', $order->fresh()->status);

        $this->travel(2)->hours();
        Pemantau::run();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(6, $product->fresh()->stock);
        $this->assertSame(1, Violation::where('user_id', $seller->id)->count());
    }

    public function test_b4_produk_ditahan_tetap_nonaktif_jika_tidak_dicentang(): void
    {
        $seller = $this->user('pedagang');
        $product = $this->product($seller, ['is_active' => false, 'rejection_reason' => 'foto belum ada']);

        $this->actingAs($seller)->put(route('pedagang.products.update', $product), $this->productForm($product, ['is_active' => 0]));
        $this->assertFalse((bool) $product->fresh()->is_active);
        $this->assertNull($product->fresh()->rejection_reason);

        $product->refresh()->update(['rejection_reason' => 'foto belum ada']);
        $form = $this->get(route('pedagang.products.edit', $product))->getContent();
        $this->assertMatchesRegularExpression('/name="is_active" value="1"\s+checked/', $form);
        $this->put(route('pedagang.products.update', $product), $this->productForm($product, ['is_active' => 1]));
        $this->assertTrue((bool) $product->fresh()->is_active);
    }

    public function test_b5_penjualan_yang_direfund_tidak_dihitung(): void
    {
        $seller = $this->user('pedagang');
        $product = $this->product($seller);
        $this->returnFor($this->order($product), ['type' => 'refund', 'status' => 'completed']);
        $this->returnFor($this->order($product), ['type' => 'replacement', 'status' => 'completed']);

        $page = $this->dashboard($seller);

        $this->assertEquals(10000, $page->viewData('revenue')['total']);
        $this->assertEquals(1, $page->viewData('topProducts')->first()->total_sold);
        $this->assertEquals(10000, $this->get(route('pedagang.products.show', $product))->viewData('totalRevenue'));
    }

    public function test_b6_barang_pengganti_memeriksa_dan_mengurangi_stok(): void
    {
        $seller = $this->user('pedagang');
        $product = $this->product($seller, ['stock' => 0]);
        $return = $this->returnFor($this->order($product), ['type' => 'replacement', 'status' => 'received']);

        $this->actingAs($seller)->post(route('pedagang.returns.send-replacement', $return))->assertSessionHasErrors('stock');
        $this->assertSame('received', $return->fresh()->status);

        $product->update(['stock' => 3]);
        $this->post(route('pedagang.returns.send-replacement', $return))->assertSessionHasNoErrors();
        $this->assertSame('replacement_shipping', $return->fresh()->status);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_b7_pesanan_belum_dibayar_tersembunyi_dari_pedagang(): void
    {
        $seller = $this->user('pedagang');
        $product = $this->product($seller);
        $unpaid = $this->order($product, ['status' => 'pending', 'paid_at' => null]);
        $expired = $this->order($product, ['status' => 'cancelled', 'paid_at' => null]);
        $refunded = $this->order($product, ['status' => 'cancelled']);

        $this->assertSame(
            [$refunded->id],
            $this->actingAs($seller)->get(route('pedagang.orders.index'))->viewData('orders')->pluck('id')->all(),
        );
        $this->assertSame([$refunded->id], $this->dashboard($seller)->viewData('recentOrders')->pluck('id')->all());
        $this->get(route('pedagang.orders.show', $unpaid))->assertForbidden();
        $this->get(route('pedagang.orders.show', $expired))->assertForbidden();
        $this->get(route('pedagang.orders.show', $refunded))->assertOk();
    }

    public function test_c1_form_ubah_produk_tidak_menimpa_stok_terbaru(): void
    {
        $seller = $this->user('pedagang');
        $product = $this->product($seller);
        $form = $this->productForm($product, ['stock_awal' => 5]);
        $product->update(['stock' => 3]);

        $this->actingAs($seller)->put(route('pedagang.products.update', $product), ['price' => 12000] + $form)
            ->assertSessionHasNoErrors();
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertEquals(12000, $product->fresh()->price);

        $this->put(route('pedagang.products.update', $product), ['stock' => 20] + $form)->assertSessionHasErrors('stock');
        $this->assertSame(3, $product->fresh()->stock);

        $this->put(route('pedagang.products.update', $product), ['stock' => 20, 'stock_awal' => 3] + $form)
            ->assertSessionHasNoErrors();
        $this->assertSame(20, $product->fresh()->stock);
    }

    public function test_c2_filter_memuat_semua_status(): void
    {
        $page = $this->actingAs($this->user('pedagang'))->get(route('pedagang.orders.index'));
        foreach (['delivered', 'cancelled'] as $status) {
            $page->assertSee("value=\"$status\"", false);
        }

        $page = $this->get(route('pedagang.returns.index'));
        foreach (['delivering', 'replacement_shipping', 'replacement_delivered', 'refund_sent'] as $status) {
            $page->assertSee("value=\"$status\"", false);
        }
    }

    public function test_c3_c5_laporan_menghitung_pesanan_menurut_waktu_bayar(): void
    {
        $this->travelTo('2026-12-15 10:00:00');
        $seller = $this->user('pedagang');
        $order = $this->order($this->product($seller), [], 2);
        $order->forceFill(['created_at' => now()->subMonth()])->save();
        $order->items()->update(['created_at' => now()->subMonth()]);

        $report = [];
        view()->composer('pedagang.reports.sales', function ($view) use (&$report) {
            $report = $view->getData();
        });
        $this->actingAs($seller)->get(route('pedagang.report.export'))->assertOk();

        $this->assertSame(1, end($report['dailyRevenue'])['count']);
        $this->assertSame(1, end($report['monthlyRevenue'])['count']);
        $this->assertEquals(20000, $report['revenue']['this_month']);
        $this->assertCount(2, $report['orderItems']);
    }

    public function test_c4_layar_refund_menyebut_ongkir(): void
    {
        $seller = $this->user('pedagang');
        $return = $this->returnFor($this->order($this->product($seller)), ['type' => 'refund', 'status' => 'received']);

        $this->actingAs($seller)->get(route('pedagang.returns.show', $return))
            ->assertSeeInOrder(['Rp 15.000', 'Sudah termasuk ongkos kirim', 'Rp 5.000']);
    }

    public function test_c6_aksi_pedagang_tidak_menimpa_pembatalan_bersamaan(): void
    {
        $seller = $this->user('pedagang');
        $order = $this->order($this->product($seller), ['status' => 'paid']);
        $stale = Order::find($order->id);
        $order->cancel('otomatis');
        $this->actingAs($seller);

        app(OrderController::class)->process($stale);
        $this->assertSame('cancelled', $order->fresh()->status);

        app(OrderController::class)->readyPickup(request(), $stale);
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_c7_profil_api_divalidasi_seperti_web(): void
    {
        $seller = $this->user('pedagang', ['store_name' => 'Toko']);
        Sanctum::actingAs($seller);

        $this->putJson('/api/user/profile', ['store_name' => '', 'store_description' => str_repeat('a', 1001)])
            ->assertJsonValidationErrors(['store_name', 'store_description']);
        $this->assertSame('Toko', $seller->fresh()->store_name);
    }

    public function test_c8_avatar_tidak_menimpa_logo_toko(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('store-logos/toko.jpg', 'x');
        $seller = $this->user('pedagang', ['store_logo' => 'store-logos/toko.jpg']);
        Sanctum::actingAs($seller);
        $this->assertSame('store-logos/toko.jpg', $seller->avatar);

        $this->post('/api/user/avatar', ['avatar' => UploadedFile::fake()->image('a.jpg')])->assertOk();
        $first = $seller->fresh()->avatar;
        $this->post('/api/user/avatar', ['avatar' => UploadedFile::fake()->image('b.jpg')])->assertOk();

        $this->assertSame('store-logos/toko.jpg', $seller->fresh()->store_logo);
        Storage::disk('public')->assertExists('store-logos/toko.jpg');
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($seller->fresh()->avatar);
    }

    public function test_riwayat_transaksi_hanya_penjualan_terbayar_milik_sendiri(): void
    {
        $this->travelTo('2026-12-15 10:00:00');
        $seller = $this->user('pedagang');
        $product = $this->product($seller);
        $now = $this->order($product);
        $refunded = $this->order($product, ['paid_at' => now()->subHour()]);
        $this->returnFor($refunded, ['type' => 'refund', 'status' => 'completed']);
        $old = $this->order($product, ['paid_at' => now()->subMonths(2)]);
        $this->order($product, ['status' => 'pending', 'paid_at' => null]);
        $this->order($product, ['status' => 'cancelled']);
        $this->order($this->product($this->user('pedagang')));

        $page = $this->actingAs($seller)->get(route('pedagang.transactions.index'))->assertOk();
        $this->assertSame([$now->id, $refunded->id, $old->id], $page->viewData('orders')->pluck('id')->all());
        $this->assertEquals(20000, $page->viewData('total'));
        $page->assertSee('Dana dikembalikan');

        $page = $this->get(route('pedagang.transactions.index', ['bulan' => '2026-10']));
        $this->assertSame([$old->id], $page->viewData('orders')->pluck('id')->all());
        $this->assertEquals(10000, $page->viewData('total'));

        $this->get(route('pedagang.transactions.index', ['bulan' => 'salah']))->assertSessionHasErrors('bulan');
        $this->actingAs($this->user('pembeli'))->get(route('pedagang.transactions.index'))->assertRedirect();
    }

    public function test_pedagang_membalas_ulasan_produknya_dan_pembeli_melihatnya(): void
    {
        $seller = $this->user('pedagang');
        $product = $this->product($seller);
        $order = $this->order($product);
        $review = Review::create(['user_id' => $order->user_id, 'product_id' => $product->id, 'order_id' => $order->id, 'rating' => 4]);

        $this->actingAs($this->user('pedagang'))->post(route('pedagang.reviews.reply', $review), ['reply' => 'Bukan punyaku'])->assertForbidden();
        $this->actingAs($seller)->post(route('pedagang.reviews.reply', $review), ['reply' => str_repeat('a', 501)])
            ->assertSessionHasErrors('reply', null, "balasan{$review->id}");
        $this->assertNull($review->fresh()->reply);

        $this->post(route('pedagang.reviews.reply', $review), ['reply' => 'Terima kasih <b>kak</b>'])->assertSessionHasNoErrors();
        $this->assertNotNull($review->fresh()->replied_at);
        $this->get(route('pedagang.reviews.index'))->assertSee('Ubah balasan');
        $this->actingAs($order->user)->get(route('shop.show', $product))
            ->assertSee('Balasan toko')->assertSee('Terima kasih <b>kak</b>');
    }

    public function test_notifikasi_pesanan_baru_ke_pedagang(): void
    {
        $seller = $this->user('pedagang');
        $order = $this->order($this->product($seller), ['status' => 'pending', 'paid_at' => null]);
        $this->assertSame(0, $seller->notifications()->count());

        $this->actingAs($order->user)->get(route('checkout.demo-pay', [$order, 'success']));

        $notification = $seller->notifications()->sole();
        $this->assertSame(TugasBaru::class, $notification->type);
        $this->actingAs($seller)->getJson(route('notifications.unread'))->assertJson(['count' => 1]);
        $this->get(route('notifications.index'))->assertOk()->assertSee('Pesanan baru');

        $this->actingAs($this->user('pedagang'))->get(route('notifications.open', $notification->id))->assertNotFound();
        $this->actingAs($seller)->get(route('notifications.open', $notification->id))
            ->assertRedirect(route('pedagang.orders.show', $order));
        $this->assertSame(0, $seller->unreadNotifications()->count());
        $this->actingAs($order->user)->get(route('notifications.index'))->assertForbidden();
    }

    public function test_notifikasi_tugas_baru_ke_kurir(): void
    {
        $kurir = $this->user('kurir');
        $seller = $this->user('pedagang');
        $order = $this->order($this->product($seller), ['status' => 'paid']);

        $this->actingAs($seller)->post(route('pedagang.orders.ready-pickup', $order));
        $this->assertSame(1, $kurir->notifications()->count());

        $return = $this->returnFor($this->order($this->product($seller)), ['type' => 'replacement', 'status' => 'pending']);
        $this->post(route('pedagang.returns.approve', $return));
        $this->assertSame(2, $kurir->notifications()->count());

        $return->update(['status' => 'received']);
        $this->post(route('pedagang.returns.send-replacement', $return));
        $this->assertSame(3, $kurir->notifications()->count());

        $this->actingAs($kurir)->get(route('notifications.index'))->assertOk()->assertSee('Tugas return baru');
    }

    public function test_paid_at_menjadi_satu_penanda_pesanan_terbayar(): void
    {
        $product = $this->product($this->user('pedagang'));
        $paid = $this->order($product);
        $cancelledAfterPaid = $this->order($product, ['status' => 'cancelled']);
        $refunded = $this->order($product);
        $this->returnFor($refunded, ['type' => 'refund', 'status' => 'completed']);
        $neverPaid = $this->order($product, ['status' => 'cancelled', 'paid_at' => null]);
        $unstamped = $this->order($product, ['status' => 'processing', 'paid_at' => null]);

        $this->assertEqualsCanonicalizing([$paid->id, $cancelledAfterPaid->id, $refunded->id], Order::paidOnce()->pluck('id')->all());
        $this->assertSame([$paid->id], Order::sale()->pluck('id')->all());
        $this->assertTrue($cancelledAfterPaid->wasPaid());
        $this->assertFalse($neverPaid->wasPaid());
        $this->assertFalse($unstamped->wasPaid());
    }
}
