<?php

namespace Tests\Feature;

use App\Events\MessageSent;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AlurTokoTest extends TestCase
{
    use RefreshDatabase;

    private User $pembeli;
    private User $tokoA;
    private User $tokoB;
    private Product $produkA;
    private Product $produkB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pembeli = $this->user('pembeli');
        $this->tokoA = $this->user('pedagang');
        $this->tokoB = $this->user('pedagang');
        $this->produkA = $this->product($this->tokoA, 10000);
        $this->produkB = $this->product($this->tokoB, 20000);
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_approved' => true]);
    }

    private function product(User $owner, int $price): Product
    {
        return Product::create([
            'user_id' => $owner->id,
            'name' => 'Produk ' . $price,
            'description' => 'Segar',
            'price' => $price,
            'stock' => 5,
            'category' => 'Sayuran',
        ]);
    }

    private function fillCart(): void
    {
        $this->pembeli->carts()->create(['product_id' => $this->produkA->id, 'quantity' => 2]);
        $this->pembeli->carts()->create(['product_id' => $this->produkB->id, 'quantity' => 1]);
    }

    private function checkout()
    {
        return $this->actingAs($this->pembeli)
            ->post(route('checkout.process'), ['shipping_address' => 'Alamat', 'phone' => '0800', 'payment_method' => 'bank_transfer']);
    }

    public function test_checkout_memisah_pesanan_per_toko_dan_dibayar_satu_per_satu(): void
    {
        $this->fillCart();
        $this->actingAs($this->pembeli)->get(route('cart.index'))->assertOk()->assertSee('50.000');
        $this->get(route('checkout.index'))->assertOk()->assertSee('2 pesanan');

        $this->checkout()->assertRedirect(route('checkout.payment'));

        [$orderA, $orderB] = Order::orderBy('id')->get()->all();
        $this->assertEquals(25000, $orderA->total);
        $this->assertEquals(25000, $orderB->total);
        $this->assertTrue($orderA->containsProductsOf($this->tokoA->id));
        $this->assertFalse($orderA->containsProductsOf($this->tokoB->id));
        $this->assertSame(3, $this->produkA->fresh()->stock);
        $this->assertSame(0, $this->pembeli->carts()->count());

        $this->get(route('checkout.payment'))->assertOk()->assertSee('2 pesanan');
        $this->get(route('checkout.demo-pay', [$orderA, 'success']))->assertRedirect(route('checkout.payment'));
        $this->get(route('checkout.payment'))->assertOk();
        $this->get(route('checkout.demo-pay', [$orderB, 'success']))
            ->assertRedirect(route('checkout.success', $orderB));

        $this->assertSame(['paid', 'paid'], Order::orderBy('id')->pluck('status')->all());
    }

    public function test_api_checkout_memisah_pesanan_per_toko(): void
    {
        $this->fillCart();

        $this->actingAs($this->pembeli, 'sanctum')->postJson('/api/orders', [
            'shipping_address' => 'Alamat',
            'phone' => '0800',
            'payment_method' => 'cash',
        ])->assertCreated()->assertJsonCount(2, 'orders')->assertJsonStructure(['data' => ['id', 'items']]);
    }

    public function test_produk_nonaktif_tidak_bisa_dibeli(): void
    {
        $this->fillCart();
        $this->produkB->update(['is_active' => false]);

        $this->checkout()->assertSessionHasErrors('stock');
        $this->assertSame(0, Order::count());

        $this->post(route('cart.add', $this->produkB))->assertSessionHasErrors('quantity');
        $this->actingAs($this->pembeli, 'sanctum')
            ->postJson('/api/cart', ['product_id' => $this->produkB->id, 'quantity' => 1])
            ->assertUnprocessable();
    }

    public function test_kurir_melihat_tombol_sesuai_tahap_return(): void
    {
        $this->fillCart();
        $this->checkout();
        $kurir = $this->user('kurir');
        $return = ProductReturn::create([
            'user_id' => $this->pembeli->id,
            'order_id' => Order::first()->id,
            'kurir_id' => $kurir->id,
            'reason' => 'Rusak',
            'type' => 'replacement',
            'status' => 'delivering',
        ]);
        $this->actingAs($kurir);

        $this->get(route('kurir.returns.show', $return))->assertSee(route('kurir.returns.deliver', $return));

        $return->update(['status' => 'received']);
        $this->get(route('kurir.returns.show', $return))->assertDontSee(route('kurir.returns.deliver', $return) . '"', false);

        $return->update(['status' => 'replacement_shipping', 'replacement_kurir_id' => $kurir->id]);
        $this->get(route('kurir.returns.show', $return))
            ->assertSee(route('kurir.returns.deliver-replacement', $return));
    }

    public function test_chat_tersimpan_walau_broadcast_gagal(): void
    {
        Event::listen(MessageSent::class, fn() => throw new \RuntimeException('server mati'));
        config(['broadcasting.default' => 'tidak-ada']);

        $this->actingAs($this->pembeli)
            ->postJson(route('chat.send', $this->tokoA), ['body' => 'Halo'])
            ->assertOk();

        $this->assertSame(1, Message::count());
        $this->get(route('chat.show', $this->tokoA))->assertOk()->assertSee('Halo');
    }

    public function test_pesan_validasi_berbahasa_indonesia(): void
    {
        $this->actingAs($this->tokoA)->postJson(route('pedagang.products.store'), [])
            ->assertJsonPath('errors.name.0', 'Nama wajib diisi.');
    }
}
