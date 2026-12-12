<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiPedagangChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['broadcasting.default' => 'null']);
    }

    private function pedagang(): User
    {
        return User::factory()->create(['role' => 'pedagang', 'is_approved' => true]);
    }

    private function pembeli(): User
    {
        return User::factory()->create(['role' => 'pembeli', 'is_approved' => true]);
    }

    private function pesananAntara(User $penjual, User $pembeli, ?User $kurir = null): Order
    {
        return Order::create([
            'user_id' => $pembeli->id,
            'seller_id' => $penjual->id,
            'kurir_id' => $kurir?->id,
            'total' => 15000,
            'shipping_cost' => 5000,
            'status' => 'paid',
        ]);
    }

    public function test_daftar_percakapan_menghitung_pesan_belum_dibaca(): void
    {
        $penjual = $this->pedagang();
        $ilham = $this->pembeli();
        $siti = $this->pembeli();
        Message::create(['sender_id' => $ilham->id, 'receiver_id' => $penjual->id, 'body' => 'Halo']);
        Message::create(['sender_id' => $ilham->id, 'receiver_id' => $penjual->id, 'body' => 'Barangnya rusak']);
        Message::create(['sender_id' => $penjual->id, 'receiver_id' => $siti->id, 'body' => 'Terima kasih']);
        Sanctum::actingAs($penjual);

        $this->getJson('/api/pedagang/chats')
            ->assertOk()
            ->assertJsonPath('unread_count', 2)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.partner.id', $siti->id)
            ->assertJsonPath('data.1.unread_count', 2)
            ->assertJsonPath('data.1.last_message.body', 'Barangnya rusak');
    }

    public function test_membuka_percakapan_menandai_pesan_masuk_dibaca(): void
    {
        $penjual = $this->pedagang();
        $ilham = $this->pembeli();
        Message::create(['sender_id' => $ilham->id, 'receiver_id' => $penjual->id, 'body' => 'Halo']);
        Sanctum::actingAs($penjual);

        $this->getJson("/api/pedagang/chats/{$ilham->id}")
            ->assertOk()
            ->assertJsonPath('partner.name', $ilham->name)
            ->assertJsonPath('data.0.mine', false);

        $this->assertDatabaseHas('messages', ['sender_id' => $ilham->id, 'is_read' => true]);
    }

    public function test_pedagang_mengirim_pesan(): void
    {
        $penjual = $this->pedagang();
        $ilham = $this->pembeli();
        $this->pesananAntara($penjual, $ilham);
        Sanctum::actingAs($penjual);

        $this->postJson("/api/pedagang/chats/{$ilham->id}", ['body' => 'Baik, saya kirim pengganti.'])
            ->assertCreated()
            ->assertJsonPath('data.mine', true);

        $this->assertDatabaseHas('messages', [
            'sender_id' => $penjual->id,
            'receiver_id' => $ilham->id,
            'body' => 'Baik, saya kirim pengganti.',
        ]);
    }

    public function test_pesan_kosong_dan_pesan_ke_diri_sendiri_ditolak(): void
    {
        $penjual = $this->pedagang();
        $ilham = $this->pembeli();
        $this->pesananAntara($penjual, $ilham);
        Sanctum::actingAs($penjual);

        $this->postJson("/api/pedagang/chats/{$ilham->id}", ['body' => ''])->assertUnprocessable();
        $this->postJson("/api/pedagang/chats/{$penjual->id}", ['body' => 'Halo'])->assertForbidden();
    }

    public function test_konteks_pesanan_harus_melibatkan_kedua_pihak(): void
    {
        $penjual = $this->pedagang();
        $ilham = $this->pembeli();
        $this->pesananAntara($penjual, $ilham);
        Sanctum::actingAs($penjual);

        $this->postJson("/api/pedagang/chats/{$ilham->id}", ['body' => 'Halo', 'order_id' => 999999])
            ->assertUnprocessable();
    }

    public function test_pedagang_tidak_bisa_mengobrol_dengan_pengguna_tanpa_hubungan(): void
    {
        $penjual = $this->pedagang();
        $orangAsing = $this->pembeli();
        $kurirAsing = User::factory()->create(['role' => 'kurir', 'is_approved' => true]);
        Sanctum::actingAs($penjual);

        foreach ([$orangAsing, $kurirAsing] as $lawan) {
            $this->getJson("/api/pedagang/chats/{$lawan->id}")->assertForbidden();
            $this->postJson("/api/pedagang/chats/{$lawan->id}", ['body' => 'Halo'])->assertForbidden();
        }
        $this->assertSame(0, Message::count());
    }

    public function test_pedagang_bisa_mengobrol_dengan_kurir_pesanannya(): void
    {
        $penjual = $this->pedagang();
        $kurir = User::factory()->create(['role' => 'kurir', 'is_approved' => true]);
        $this->pesananAntara($penjual, $this->pembeli(), $kurir);
        Sanctum::actingAs($penjual);

        $this->postJson("/api/pedagang/chats/{$kurir->id}", ['body' => 'Pesanan siap diambil.'])
            ->assertCreated();
        $this->getJson("/api/pedagang/chats/{$kurir->id}")->assertOk();
    }

    public function test_pembeli_boleh_bertanya_ke_pedagang_tanpa_pesanan(): void
    {
        $penjual = $this->pedagang();
        $pembeli = $this->pembeli();

        $this->assertTrue($pembeli->bolehMengobrolDengan($penjual));
        $this->assertFalse($penjual->bolehMengobrolDengan($pembeli));

        Message::create(['sender_id' => $pembeli->id, 'receiver_id' => $penjual->id, 'body' => 'Ready?']);
        $this->assertTrue($penjual->bolehMengobrolDengan($pembeli));
    }

    public function test_pembeli_tidak_bisa_memakai_api_chat_pedagang(): void
    {
        Sanctum::actingAs($this->pembeli());

        $this->getJson('/api/pedagang/chats')->assertForbidden();
    }
}
