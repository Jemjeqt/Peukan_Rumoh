<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data uji untuk chat, badge tab, pendapatan bulan berjalan, return refund
 * berstatus diterima, dan ulasan belum dibalas milik pedagang2.
 *
 * Hanya menambah data, tidak mengubah atau menghapus baris yang sudah ada.
 * Aman dijalankan berulang: tiap bagian dilewati bila datanya sudah ada.
 * Jalankan: php artisan db:seed --class=UatChatDanPembeliSeeder
 */
class UatChatDanPembeliSeeder extends Seeder
{
    private const PENANDA_ALAMAT = '[UAT-CHAT] Jl. Teuku Umar No. 8, Banda Aceh';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Seeder akun demo dilewati di lingkungan produksi.');

            return;
        }

        $pedagang = User::where('email', 'pedagang2@peukanrumoh.com')->firstOrFail();
        $kurir = User::where('email', 'kurir@peukanrumoh.com')->firstOrFail();
        $produk = Product::where('user_id', $pedagang->id)->orderBy('id')->get();
        abort_if($produk->count() < 3, 500, 'pedagang2 butuh minimal 3 produk. Jalankan PedagangDuaSeeder dulu.');

        $pembeli = collect([
            'ilham' => 'Muhammad Ilham',
            'siti' => 'Siti Rahmah',
            'nurul' => 'Nurul Aini',
            'fajar' => 'Fajar Maulana',
        ])->map(fn (string $nama, string $kunci) => User::firstOrCreate(
            ['email' => "uji-{$kunci}@peukanrumoh.com"],
            [
                'name' => $nama,
                'password' => Hash::make('password'),
                'role' => 'pembeli',
                'is_approved' => true,
                'email_verified_at' => now(),
            ],
        ));

        $pesanan = $this->buatPesanan($pedagang, $kurir, $pembeli, $produk);
        $this->buatReturn($pesanan, $pembeli, $kurir);
        $this->buatUlasan($pesanan, $pembeli, $produk);
        $this->buatPesan($pedagang, $pembeli, $pesanan);
    }

    private function buatPesanan(User $pedagang, User $kurir, $pembeli, $produk): array
    {
        if (Order::where('seller_id', $pedagang->id)->where('shipping_address', self::PENANDA_ALAMAT)->exists()) {
            return Order::where('seller_id', $pedagang->id)
                ->where('shipping_address', self::PENANDA_ALAMAT)
                ->orderBy('id')->get()->all();
        }

        $baris = [
            ['ilham', 'paid', ['paid_at' => now()->subHours(1)], [[0, 2]]],
            ['siti', 'paid', ['paid_at' => now()->subHours(3)], [[1, 1], [2, 1]]],
            ['nurul', 'paid', ['paid_at' => now()->subHours(6)], [[0, 1]]],
            ['fajar', 'paid', ['paid_at' => now()->subHours(9)], [[2, 3]]],
            ['ilham', 'processing', ['paid_at' => now()->subDay()], [[1, 2]]],
            ['siti', 'completed', ['paid_at' => now()->subDays(2), 'delivered_at' => now()->subDay(), 'kurir_id' => $kurir->id], [[0, 3], [1, 2]]],
            ['nurul', 'completed', ['paid_at' => now()->subDays(3), 'delivered_at' => now()->subDays(2), 'kurir_id' => $kurir->id], [[2, 4]]],
            ['fajar', 'completed', ['paid_at' => now()->subDays(4), 'delivered_at' => now()->subDays(3), 'kurir_id' => $kurir->id], [[0, 5]]],
            ['ilham', 'completed', ['paid_at' => now()->subDays(5), 'delivered_at' => now()->subDays(4), 'kurir_id' => $kurir->id], [[1, 1]]],
        ];

        $hasil = [];
        foreach ($baris as [$kunci, $status, $waktu, $item]) {
            $order = Order::create(array_merge([
                'user_id' => $pembeli[$kunci]->id,
                'seller_id' => $pedagang->id,
                'status' => $status,
                'shipping_address' => self::PENANDA_ALAMAT,
                'phone' => '081234567890',
                'payment_method' => 'bank_transfer',
                'total' => 0,
            ], $waktu));

            foreach ($item as [$indeks, $jumlah]) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $produk[$indeks]->id,
                    'product_name' => $produk[$indeks]->name,
                    'price' => $produk[$indeks]->price,
                    'quantity' => $jumlah,
                    'subtotal' => $produk[$indeks]->price * $jumlah,
                ]);
            }

            $order->update([
                'total' => $order->items()->sum('subtotal') + Order::SHIPPING_COST,
                'shipping_cost' => Order::SHIPPING_COST,
            ]);
            $hasil[] = $order;
        }

        return $hasil;
    }

    private function buatReturn(array $pesanan, $pembeli, User $kurir): void
    {
        $untukRefund = $pesanan[8];
        $untukPengganti = $pesanan[6];

        if (! ProductReturn::where('order_id', $untukRefund->id)->exists()) {
            ProductReturn::create([
                'user_id' => $pembeli['ilham']->id,
                'order_id' => $untukRefund->id,
                'kurir_id' => $kurir->id,
                'reason' => 'Wortel yang diterima layu dan sebagian busuk.',
                'type' => 'refund',
                'status' => 'received',
                'approved_at' => now()->subDays(2),
                'picked_up_at' => now()->subDay(),
                'received_at' => now()->subHours(5),
            ]);
        }

        if (! ProductReturn::where('order_id', $untukPengganti->id)->exists()) {
            ProductReturn::create([
                'user_id' => $pembeli['nurul']->id,
                'order_id' => $untukPengganti->id,
                'reason' => 'Jumlah barang kurang dari yang dipesan.',
                'type' => 'replacement',
                'status' => 'pending',
            ]);
        }
    }

    private function buatUlasan(array $pesanan, $pembeli, $produk): void
    {
        $ulasan = [
            [$pembeli['siti'], $produk[0], $pesanan[5], 5, 'Tomat segar dan rapi, pengiriman cepat.', null],
            [$pembeli['siti'], $produk[1], $pesanan[5], 4, 'Wortel manis, kemasan agak penyok.', null],
            [$pembeli['nurul'], $produk[2], $pesanan[6], 2, 'Isinya kurang dari jumlah pesanan.', null],
            [$pembeli['fajar'], $produk[0], $pesanan[7], 5, 'Langganan terus, selalu segar.', 'Terima kasih Kak Fajar, ditunggu pesanan berikutnya.'],
        ];

        foreach ($ulasan as [$penulis, $barang, $order, $bintang, $komentar, $balasan]) {
            Review::firstOrCreate(
                ['user_id' => $penulis->id, 'product_id' => $barang->id, 'order_id' => $order->id],
                [
                    'rating' => $bintang,
                    'comment' => $komentar,
                    'reply' => $balasan,
                    'replied_at' => $balasan ? now()->subHours(2) : null,
                ],
            );
        }
    }

    private function buatPesan(User $pedagang, $pembeli, array $pesanan): void
    {
        $sudahAda = Message::whereIn('sender_id', $pembeli->pluck('id'))
            ->where('receiver_id', $pedagang->id)
            ->exists();
        if ($sudahAda) {
            return;
        }

        $kirim = function (User $dari, User $ke, string $isi, $waktu, bool $dibaca, ?Order $order = null) {
            Message::forceCreate([
                'sender_id' => $dari->id,
                'receiver_id' => $ke->id,
                'order_id' => $order?->id,
                'body' => $isi,
                'is_read' => $dibaca,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        };

        $ilham = $pembeli['ilham'];
        $kirim($ilham, $pedagang, 'Halo kak, pesanan saya sudah dibayar. Kapan dikirim?', now()->subMinutes(50), true, $pesanan[0]);
        $kirim($pedagang, $ilham, 'Halo Kak Ilham, pesanan diproses hari ini dan dikirim besok pagi.', now()->subMinutes(45), true);
        $kirim($ilham, $pedagang, 'Wortel yang kemarin layu, boleh minta diganti?', now()->subMinutes(20), false, $pesanan[8]);
        $kirim($ilham, $pedagang, 'Saya sudah ajukan return lewat aplikasi ya kak.', now()->subMinutes(18), false, $pesanan[8]);

        $siti = $pembeli['siti'];
        $kirim($siti, $pedagang, 'Terima kasih, barangnya sudah sampai dengan baik.', now()->subDay(), true, $pesanan[5]);
        $kirim($pedagang, $siti, 'Sama-sama Kak Siti, ditunggu pesanan berikutnya.', now()->subDay()->addMinutes(10), true);

        $panjang = str_repeat('Mohon dicek kembali jumlah barang pada pesanan saya. ', 36);
        $kirim($pembeli['nurul'], $pedagang, trim($panjang), now()->subHours(4), false, $pesanan[6]);
    }
}
