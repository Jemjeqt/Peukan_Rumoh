<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\Review;
use App\Models\User;
use App\Models\Violation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Data demo lengkap untuk modul Pedagang, berpusat pada pedagang2@peukanrumoh.com.
 * Semua waktu relatif terhadap now(), jadi batas waktu (proses 48 jam, siap 24 jam,
 * respons return 3 hari) selalu terlihat dekat. Dijalankan dari DatabaseSeeder
 * setelah PedagangDuaSeeder; dilewati kalau pedagang2 sudah punya lebih dari 5 produk.
 */
class DemoPedagangLengkapSeeder extends Seeder
{
    private const ALAMAT = [
        'Jl. Teuku Umar No. 8, Banda Aceh',
        'Jl. Merdeka No. 21, Banda Aceh',
        'Jl. Panglima Polem No. 5, Banda Aceh',
        'Jl. Diponegoro No. 14, Banda Aceh',
    ];

    private const BAYAR = ['bank_transfer', 'e_wallet', 'cash'];

    private int $urutan = 0;

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Seeder akun demo dilewati di lingkungan produksi.');

            return;
        }

        $pedagang = User::where('email', 'pedagang2@peukanrumoh.com')->firstOrFail();
        if (Product::where('user_id', $pedagang->id)->count() > 5) {
            return;
        }

        Model::withoutEvents(function () use ($pedagang) {
            $kurir = User::where('email', 'kurir@peukanrumoh.com')->firstOrFail();
            $kurirDua = $this->akun('kurir2@peukanrumoh.com', 'Kurir Dua', 'kurir', ['phone' => '081234567894', 'address' => 'Banda Aceh']);
            $pembeli = $this->pembeli();
            $produk = $this->produk($pedagang);

            $aktif = $this->pesananBerjalan($pedagang, $pembeli, $produk, $kurir, $kurirDua);
            $selesai = $this->pesananSelesai($pedagang, $pembeli, $produk, $kurir);
            $this->returns($selesai, $kurir, $kurirDua);
            $this->ulasan($selesai);
            $this->percakapan($pedagang, $pembeli, $kurir, $kurirDua, $aktif, $selesai);
            $this->notifikasi($pedagang, $aktif, $selesai);
            $this->akunLain($pembeli);
        });
    }

    private function akun(string $email, string $nama, string $peran, array $lain = []): User
    {
        return Model::unguarded(fn () => User::firstOrCreate(['email' => $email], $lain + [
            'name' => $nama,
            'password' => Hash::make('password'),
            'role' => $peran,
            'is_approved' => true,
            'email_verified_at' => now(),
        ]));
    }

    private function pembeli(): array
    {
        return collect([
            'ilham' => 'Muhammad Ilham',
            'siti' => 'Siti Rahmah',
            'nurul' => 'Nurul Aini',
            'fajar' => 'Fajar Maulana',
            'dewi' => 'Dewi Lestari',
            'rizki' => 'Rizki Pratama',
        ])->map(fn (string $nama, string $kunci) => $this->akun("uji-{$kunci}@peukanrumoh.com", $nama, 'pembeli', ['phone' => null]))
            ->all();
    }

    /** @return array<string, Product> */
    private function produk(User $pedagang): array
    {
        $ada = Product::where('user_id', $pedagang->id)->get()->keyBy('name');

        $baru = [
            'bayam' => ['Bayam Ikat Segar', 'Bayam hijau segar, dipanen pagi hari dari kebun lokal.', 6000, 4, 'Sayuran', 'photo-1576045057995-568f588f82fb', true, null],
            'cabai' => ['Cabai Rawit (250g)', 'Cabai rawit merah, pedas dan segar untuk sambal.', 18000, 3, 'Sayuran', 'photo-1583119022894-919a68a3d0e3', true, null],
            'telur' => ['Telur Ayam Negeri (1kg)', 'Telur ayam negeri ukuran sedang, dikemas rapi anti pecah.', 28000, 0, 'Protein', 'photo-1582722872445-44dc5f7e3c8f', true, null],
            'bawang' => ['Bawang Merah (500g)', 'Bawang merah Brebes pilihan, kering dan wangi.', 22000, 35, 'Bumbu', 'photo-1618512496248-a07fe83aa8cb', true, null],
            'ikan' => ['Ikan Nila Segar (1kg)', 'Ikan nila hidup dari kolam, dibersihkan sesuai permintaan.', 38000, 22, 'Ikan', 'photo-1535591273668-578e31182c4f', true, null],
            'daging' => ['Daging Sapi Giling (500g)', 'Daging sapi giling segar tanpa campuran lemak berlebih.', 65000, 12, 'Daging', 'photo-1602470520998-f4a52199a3d6', true, null],
            'beras' => ['Beras Premium (5kg)', 'Beras putih premium, pulen dan wangi untuk keluarga.', 75000, 40, 'Sembako', 'photo-1536304993881-ff6e9eefa2a6', true, null],
            'gula' => ['Gula Pasir (1kg)', 'Gula pasir putih bersih, kemasan plastik tebal.', 16000, 60, 'Sembako', 'photo-1536304993881-ff6e9eefa2a6', true, null],
            'jeruk' => ['Jeruk Peras (1kg)', 'Jeruk peras manis, cocok untuk jus dan minuman segar.', 24000, 25, 'Buah', 'photo-1547514701-42782101795e', false, null],
            'sabun' => ['Sabun Cuci Piring (800ml)', 'Sabun cuci piring cair, busa melimpah dan mudah dibilas.', 15000, 2, 'Kebutuhan Harian', 'photo-1585421514738-01798e348b17', true, null],
            'mie' => ['Mie Goreng Instan', 'Mie.', 3500, 50, 'Kebutuhan Harian', null, false, 'foto belum ada; deskripsi minimal 20 karakter'],
        ];

        $hasil = [
            'tomat' => $ada['Tomat Merah (500g)'],
            'wortel' => $ada['Wortel Organik (500g)'],
            'pisang' => $ada['Pisang Cavendish (1 sisir)'],
            'tahu' => $ada['Tahu Putih (5 pcs)'],
            'minyak' => $ada['Minyak Goreng (1L)'],
        ];

        foreach ($baru as $kunci => [$nama, $deskripsi, $harga, $stok, $kategori, $foto, $aktif, $alasan]) {
            $hasil[$kunci] = Product::create([
                'user_id' => $pedagang->id,
                'name' => $nama,
                'description' => $deskripsi,
                'price' => $harga,
                'stock' => $stok,
                'category' => $kategori,
                'image' => $foto ? "https://images.unsplash.com/{$foto}?w=400" : null,
                'is_active' => $aktif,
                'rejection_reason' => $alasan,
            ]);
        }

        return $hasil;
    }

    /** @param array<int, array{Product, int}> $item */
    private function buatPesanan(User $penjual, User $pembeli, string $status, array $item, array $waktu, array $lain = []): Order
    {
        $this->urutan++;
        $dibayar = $waktu['paid_at'];

        $order = Order::forceCreate($lain + $waktu + [
            'user_id' => $pembeli->id,
            'seller_id' => $penjual->id,
            'status' => $status,
            'payment_method' => self::BAYAR[$this->urutan % 3],
            'shipping_address' => self::ALAMAT[$this->urutan % 4],
            'phone' => '08123456' . str_pad((string) (7000 + $this->urutan), 4, '0', STR_PAD_LEFT),
            'total' => 0,
            'shipping_cost' => Order::SHIPPING_COST,
            'created_at' => $dibayar->copy()->subMinutes(6),
            'updated_at' => $dibayar,
        ]);

        $subtotal = 0;
        foreach ($item as [$barang, $jumlah]) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $barang->id,
                'product_name' => $barang->name,
                'price' => $barang->price,
                'quantity' => $jumlah,
                'subtotal' => $barang->price * $jumlah,
            ]);
            $subtotal += $barang->price * $jumlah;
        }
        $order->forceFill(['total' => $subtotal + Order::SHIPPING_COST])->save();

        return $order;
    }

    /** @return array<string, Order> */
    private function pesananBerjalan(User $pedagang, array $pembeli, array $p, User $kurir, User $kurirDua): array
    {
        $jam = fn (int $n) => now()->subHours($n);
        $o = [];

        $o['paid_hampir_lewat'] = $this->buatPesanan($pedagang, $pembeli['ilham'], 'paid', [[$p['tomat'], 2]], ['paid_at' => $jam(44)]);
        $o['paid_a'] = $this->buatPesanan($pedagang, $pembeli['siti'], 'paid', [[$p['wortel'], 1], [$p['pisang'], 1]], ['paid_at' => $jam(20)]);
        $o['paid_b'] = $this->buatPesanan($pedagang, $pembeli['nurul'], 'paid', [[$p['bawang'], 3]], ['paid_at' => $jam(2)]);
        $o['paid_c'] = $this->buatPesanan($pedagang, $pembeli['fajar'], 'paid', [[$p['ikan'], 1]], ['paid_at' => $jam(1)], ['notes' => 'Tolong dipilihkan yang besar.']);

        $o['proses_hampir_lewat'] = $this->buatPesanan($pedagang, $pembeli['dewi'], 'processing', [[$p['beras'], 1]], ['paid_at' => $jam(30), 'processed_at' => $jam(21)]);
        $o['proses'] = $this->buatPesanan($pedagang, $pembeli['rizki'], 'processing', [[$p['gula'], 2]], ['paid_at' => $jam(6), 'processed_at' => $jam(3)]);

        $o['siap_a'] = $this->buatPesanan($pedagang, $pembeli['ilham'], 'ready_pickup', [[$p['daging'], 1]], [
            'paid_at' => $jam(12), 'processed_at' => $jam(9), 'kurir_id' => $kurir->id, 'kurir_assigned_at' => $jam(5),
        ]);
        $o['siap_b'] = $this->buatPesanan($pedagang, $pembeli['siti'], 'ready_pickup', [[$p['tahu'], 4]], [
            'paid_at' => $jam(8), 'processed_at' => $jam(5), 'kurir_id' => $kurirDua->id, 'kurir_assigned_at' => $jam(2),
        ]);

        $o['dikirim'] = $this->buatPesanan($pedagang, $pembeli['nurul'], 'shipped', [[$p['minyak'], 2]], [
            'paid_at' => $jam(26), 'processed_at' => $jam(22), 'kurir_id' => $kurir->id, 'kurir_assigned_at' => $jam(20), 'picked_up_at' => $jam(3),
        ]);

        $o['tiba_a'] = $this->buatPesanan($pedagang, $pembeli['fajar'], 'delivered', [[$p['tomat'], 3]], [
            'paid_at' => $jam(72), 'processed_at' => $jam(68), 'kurir_id' => $kurir->id, 'kurir_assigned_at' => $jam(64),
            'picked_up_at' => $jam(40), 'delivered_at' => $jam(26),
        ]);
        $o['tiba_b'] = $this->buatPesanan($pedagang, $pembeli['dewi'], 'delivered', [[$p['pisang'], 2]], [
            'paid_at' => $jam(96), 'processed_at' => $jam(90), 'kurir_id' => $kurirDua->id, 'kurir_assigned_at' => $jam(86),
            'picked_up_at' => $jam(60), 'delivered_at' => $jam(50),
        ]);

        $o['batal_a'] = $this->buatPesanan($pedagang, $pembeli['rizki'], 'cancelled', [[$p['wortel'], 2]], ['paid_at' => $jam(24 * 4)], [
            'cancel_reason' => 'Tidak diproses pedagang. Dana dikembalikan (simulasi).',
        ]);
        $o['batal_b'] = $this->buatPesanan($pedagang, $pembeli['ilham'], 'cancelled', [[$p['bawang'], 1]], ['paid_at' => $jam(24 * 6), 'processed_at' => $jam(24 * 6 - 1)], [
            'cancel_reason' => 'Tidak disiapkan pedagang sampai batas waktu. Dana dikembalikan (simulasi).',
        ]);

        return $o;
    }

    /** @return Order[] urut dari yang terbaru */
    private function pesananSelesai(User $pedagang, array $pembeli, array $p, User $kurir): array
    {
        $hariLalu = [3, 4, 5, 6, 8, 9, 10, 15, 22, 30, 45, 55, 70, 80, 95, 115, 130, 150, 160, 185, 215, 245];
        $urutanBarang = ['tomat', 'wortel', 'pisang', 'tahu', 'minyak', 'bawang', 'ikan', 'daging', 'beras', 'gula'];
        $namaPembeli = array_keys($pembeli);

        $hasil = [];
        foreach ($hariLalu as $i => $hari) {
            $dibayar = now()->subDays($hari)->setTime(9 + $i % 8, 15 * ($i % 4));
            $item = [[$p[$urutanBarang[$i % 10]], 1 + $i % 3]];
            if ($i % 2 === 0) {
                $item[] = [$p[$urutanBarang[($i + 3) % 10]], 1];
            }

            $hasil[] = $this->buatPesanan($pedagang, $pembeli[$namaPembeli[$i % 6]], 'completed', $item, [
                'paid_at' => $dibayar,
                'processed_at' => $dibayar->copy()->addHours(3),
                'kurir_id' => $kurir->id,
                'kurir_assigned_at' => $dibayar->copy()->addHours(5),
                'picked_up_at' => $dibayar->copy()->addHours(20),
                'delivered_at' => $dibayar->copy()->addDays(2),
            ]);
        }

        return $hasil;
    }

    private function returns(array $selesai, User $kurir, User $kurirDua): void
    {
        $jam = fn (float $n) => now()->subMinutes((int) ($n * 60));
        $bukti = 'https://images.unsplash.com/photo-1447175008436-054170c2e979?w=400';

        $baris = [
            ['refund', 'pending', 'Sayuran layu dan sebagian busuk saat diterima.', ['created_at' => $jam(6)]],
            ['replacement', 'pending', 'Jumlah barang kurang dari yang dipesan.', ['created_at' => $jam(68)]],
            ['refund', 'pickup', 'Kemasan bocor, barang basah semua.', ['created_at' => $jam(30), 'approved_at' => $jam(5), 'kurir_id' => $kurir->id]],
            ['replacement', 'delivering', 'Produk tidak sesuai pesanan.', ['created_at' => $jam(40), 'approved_at' => $jam(26), 'picked_up_at' => $jam(3), 'kurir_id' => $kurir->id]],
            ['refund', 'received', 'Barang rusak saat sampai.', [
                'created_at' => $jam(72), 'approved_at' => $jam(60), 'picked_up_at' => $jam(30), 'received_at' => $jam(4), 'kurir_id' => $kurir->id,
            ]],
            ['replacement', 'received', 'Sebagian barang busuk.', [
                'created_at' => $jam(80), 'approved_at' => $jam(70), 'picked_up_at' => $jam(30), 'received_at' => $jam(6), 'kurir_id' => $kurirDua->id,
            ]],
            ['replacement', 'replacement_shipping', 'Warna dan ukuran berbeda dari foto.', [
                'created_at' => $jam(100), 'approved_at' => $jam(90), 'picked_up_at' => $jam(60), 'received_at' => $jam(30), 'replacement_shipped_at' => $jam(5),
                'kurir_id' => $kurir->id, 'replacement_kurir_id' => $kurirDua->id,
            ]],
            ['replacement', 'replacement_delivered', 'Barang pecah di dalam kemasan.', [
                'created_at' => $jam(120), 'approved_at' => $jam(110), 'picked_up_at' => $jam(80), 'received_at' => $jam(50), 'replacement_shipped_at' => $jam(20),
                'replacement_delivered_at' => $jam(2), 'kurir_id' => $kurir->id, 'replacement_kurir_id' => $kurir->id,
            ]],
            ['refund', 'refund_sent', 'Barang tidak segar sama sekali.', [
                'created_at' => $jam(140), 'approved_at' => $jam(130), 'picked_up_at' => $jam(100), 'received_at' => $jam(60), 'refund_sent_at' => $jam(8), 'kurir_id' => $kurirDua->id,
            ]],
            ['refund', 'completed', 'Isi paket tertukar dengan pesanan lain.', [
                'created_at' => $jam(200), 'approved_at' => $jam(190), 'picked_up_at' => $jam(160), 'received_at' => $jam(130), 'refund_sent_at' => $jam(100),
                'completed_at' => $jam(90), 'kurir_id' => $kurir->id,
            ]],
            ['replacement', 'completed', 'Produk cacat dari pabrik.', [
                'created_at' => $jam(240), 'approved_at' => $jam(230), 'picked_up_at' => $jam(200), 'received_at' => $jam(170), 'replacement_shipped_at' => $jam(150),
                'replacement_delivered_at' => $jam(110), 'completed_at' => $jam(100), 'kurir_id' => $kurir->id, 'replacement_kurir_id' => $kurirDua->id,
            ]],
            ['refund', 'rejected', 'Barang tidak sesuai selera.', ['created_at' => $jam(260), 'rejection_notes' => 'Alasan tidak termasuk kerusakan atau ketidaksesuaian barang.']],
        ];

        foreach ($baris as $i => [$jenis, $status, $alasan, $waktu]) {
            $order = $selesai[$i];

            ProductReturn::forceCreate($waktu + [
                'user_id' => $order->user_id,
                'order_id' => $order->id,
                'reason' => $alasan,
                'evidence' => $bukti,
                'type' => $jenis,
                'status' => $status,
                'updated_at' => $waktu['created_at'],
            ]);
        }
    }

    private function ulasan(array $selesai): void
    {
        $bintang = [5, 4, 5, 3, 5, 1, 4, 5, 2, 5, 4, 3, 5, 4];
        $komentar = [
            5 => ['Segar dan rapi, pengiriman cepat.', 'Langganan terus, selalu bagus.', 'Kualitas konsisten, harga wajar.'],
            4 => ['Bagus, hanya kemasan agak penyok.', 'Barang sesuai, pengiriman agak lama.'],
            3 => ['Standar saja, ada sebagian yang kurang segar.'],
            2 => ['Isinya kurang dari jumlah pesanan.'],
            1 => ['Barang layu dan tidak sesuai foto.'],
        ];
        $balasan = [
            5 => 'Terima kasih sudah berbelanja, ditunggu pesanan berikutnya.',
            4 => 'Terima kasih masukannya, kemasan akan kami perbaiki.',
        ];

        foreach ($bintang as $i => $nilai) {
            $order = $selesai[$i];
            $item = $order->items()->first();
            $dibalas = isset($balasan[$nilai]) && $i % 2 === 0;
            $waktu = min($order->delivered_at->copy()->addDay(), now()->subMinutes(30));

            Review::forceCreate([
                'user_id' => $order->user_id,
                'product_id' => $item->product_id,
                'order_id' => $order->id,
                'rating' => $nilai,
                'comment' => $komentar[$nilai][$i % count($komentar[$nilai])],
                'reply' => $dibalas ? $balasan[$nilai] : null,
                'replied_at' => $dibalas ? $waktu->copy()->addHours(3) : null,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }
    }

    private function percakapan(User $pedagang, array $pembeli, User $kurir, User $kurirDua, array $aktif, array $selesai): void
    {
        $kirim = function (User $dari, User $ke, string $isi, int $menit, bool $dibaca, ?Order $order = null) {
            $waktu = now()->subMinutes($menit);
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
        $kirim($ilham, $pedagang, 'Halo kak, pesanan tomat saya sudah dibayar. Kapan dikirim?', 120, true, $aktif['paid_hampir_lewat']);
        $kirim($pedagang, $ilham, 'Halo Kak Ilham, pesanan segera diproses hari ini.', 110, true);
        $kirim($ilham, $pedagang, 'Baik kak, ditunggu ya. Mohon dipilihkan yang merah merata.', 25, false, $aktif['paid_hampir_lewat']);

        $siti = $pembeli['siti'];
        $kirim($siti, $pedagang, 'Terima kasih, barangnya sudah sampai dengan baik.', 1440, true, $selesai[2]);
        $kirim($pedagang, $siti, 'Sama-sama Kak Siti, ditunggu pesanan berikutnya.', 1430, true);

        $kirim($pembeli['nurul'], $pedagang, trim(str_repeat('Mohon dicek kembali jumlah barang pada pesanan saya. ', 36)), 240, false, $selesai[1]);

        $fajar = $pembeli['fajar'];
        $kirim($fajar, $pedagang, 'Kak, pesanan tomat saya sudah sampai tapi belum sempat saya konfirmasi.', 600, true, $aktif['tiba_a']);
        $kirim($pedagang, $fajar, 'Siap Kak, silakan dikonfirmasi lewat aplikasi kalau sudah diterima.', 590, true);

        $kirim($pembeli['dewi'], $pedagang, 'Apakah beras premium bisa dikirim sore ini?', 15, false, $aktif['proses_hampir_lewat']);

        $kirim($kurir, $pedagang, 'Saya sudah dekat kios, paket daging sudah siap diambil?', 90, true, $aktif['siap_a']);
        $kirim($pedagang, $kurir, 'Sudah siap Pak, silakan ambil di meja depan.', 85, true);
        $kirim($kurir, $pedagang, 'Baik, saya sampai 10 menit lagi.', 8, false, $aktif['siap_a']);

        $kirim($pedagang, $kurirDua, 'Pak, paket tahu sudah dikemas, bisa diambil kapan?', 50, true, $aktif['siap_b']);
    }

    private function notifikasi(User $pedagang, array $aktif, array $selesai): void
    {
        $daftar = [
            ['Pesanan baru', "Pesanan #{$aktif['paid_c']->id} sudah dibayar dan menunggu diproses.", "/pedagang/orders/{$aktif['paid_c']->id}", 60, false],
            ['Pesanan baru', "Pesanan #{$aktif['paid_b']->id} sudah dibayar dan menunggu diproses.", "/pedagang/orders/{$aktif['paid_b']->id}", 120, false],
            ['Permintaan return baru', 'Return #1 menunggu keputusan Anda.', '/pedagang/returns/1', 360, false],
            ['Barang return diterima', 'Return #5 sudah sampai. Kirim barang pengganti atau pengembalian uang.', '/pedagang/returns/5', 240, false],
            ['Pesanan baru', "Pesanan #{$aktif['paid_a']->id} sudah dibayar dan menunggu diproses.", "/pedagang/orders/{$aktif['paid_a']->id}", 1200, true],
            ['Pesanan baru', "Pesanan #{$aktif['proses']->id} sudah dibayar dan menunggu diproses.", "/pedagang/orders/{$aktif['proses']->id}", 2000, true],
            ['Permintaan return baru', 'Return #2 menunggu keputusan Anda.', '/pedagang/returns/2', 4300, true],
            ['Pesanan baru', "Pesanan #{$selesai[0]->id} sudah dibayar dan menunggu diproses.", "/pedagang/orders/{$selesai[0]->id}", 4400, true],
        ];

        foreach ($daftar as [$judul, $pesan, $url, $menit, $dibaca]) {
            $waktu = now()->subMinutes($menit);
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\TugasBaru',
                'notifiable_type' => User::class,
                'notifiable_id' => $pedagang->id,
                'data' => json_encode(['judul' => $judul, 'pesan' => $pesan, 'url' => $url]),
                'read_at' => $dibaca ? $waktu->copy()->addMinutes(20) : null,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }
    }

    private function akunLain(array $pembeli): void
    {
        $ditangguhkan = $this->akun('pedagang3@peukanrumoh.com', 'Pedagang Tiga', 'pedagang', [
            'phone' => '081277700033',
            'address' => 'Pasar Peunayong, Kios No. 7',
            'store_name' => 'Toko Pasar Tiga',
            'store_description' => 'Menjual hasil kebun dan bahan masakan harian.',
            'suspended_until' => now()->addDays(5),
        ]);

        $sayur = Product::create([
            'user_id' => $ditangguhkan->id,
            'name' => 'Kangkung Segar (1 ikat)',
            'description' => 'Kangkung segar dari kebun sendiri, dipetik pagi hari.',
            'price' => 5000,
            'stock' => 30,
            'category' => 'Sayuran',
            'image' => 'https://images.unsplash.com/photo-1576045057995-568f588f82fb?w=400',
            'is_active' => true,
        ]);

        foreach ([20, 12, 3] as $hari) {
            $order = $this->buatPesanan($ditangguhkan, $pembeli['siti'], 'cancelled', [[$sayur, 2]], ['paid_at' => now()->subDays($hari + 2)], [
                'cancel_reason' => 'Tidak diproses pedagang. Dana dikembalikan (simulasi).',
            ]);

            Violation::forceCreate([
                'user_id' => $ditangguhkan->id,
                'order_id' => $order->id,
                'type' => 'pesanan_tidak_diproses',
                'created_at' => now()->subDays($hari),
                'updated_at' => now()->subDays($hari),
            ]);
        }

        $this->akun('pedagang4@peukanrumoh.com', 'Pedagang Empat', 'pedagang', [
            'is_approved' => false,
            'email_verified_at' => null,
            'phone' => null,
            'address' => null,
            'store_name' => null,
            'store_description' => null,
        ]);
    }
}
