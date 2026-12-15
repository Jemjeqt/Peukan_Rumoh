<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data uji untuk semua fitur modul Pedagang: 3 pedagang pasar (masing-masing 10 produk
 * dengan foto asli di database/seeders/images/produk), 2 kurir, 4 pembeli, lalu pesanan
 * di semua status, return, ulasan, chat, dan notifikasi.
 *
 * Lokal: php artisan db:seed --class=PasarSeeder
 * Produksi: hanya jalan kalau SEED_PASSWORD diisi (kata sandi semua akun uji), misalnya
 * SEED_PASSWORD='...' php artisan db:seed --class=PasarSeeder --force
 * Semua waktu relatif terhadap now(). Dilewati kalau pedagang pertama sudah ada.
 */
class PasarSeeder extends Seeder
{
    private const ALAMAT = [
        'Jl. Teuku Umar No. 8, Banda Aceh',
        'Jl. Merdeka No. 21, Banda Aceh',
        'Jl. Panglima Polem No. 5, Banda Aceh',
        'Jl. Diponegoro No. 14, Banda Aceh',
    ];

    private const BAYAR = ['bank_transfer', 'e_wallet', 'cash'];

    private const PEDAGANG = [
        [
            'email' => 'pedagang.sayur@peukanrumoh.com',
            'nama' => 'Aminah Hasan',
            'phone' => '081277700001',
            'alamat' => 'Pasar Peunayong, Kios No. 7, Banda Aceh',
            'toko' => 'Toko Sayur Bu Aminah',
            'deskripsi' => 'Sayur segar dan bumbu dapur langsung dari petani sekitar Banda Aceh, dipetik tiap pagi.',
            'riwayat' => 22,
            'return' => 12,
            'ulasan' => 14,
            'produk' => [
                ['bayam', 'Bayam Segar (1 ikat)', 'Bayam hijau segar, satu ikat sekitar 250 g. Cocok untuk sayur bening dan tumis.', 5000, 40, 'Sayuran', true],
                ['kangkung', 'Kangkung Segar (1 ikat)', 'Kangkung air segar, satu ikat sekitar 300 g. Enak ditumis dengan terasi.', 4000, 50, 'Sayuran', true],
                ['wortel', 'Wortel (500 g)', 'Wortel segar berwarna oranye, manis dan renyah. Cocok untuk sup dan tumisan.', 9000, 35, 'Sayuran', true],
                ['tomat', 'Tomat Merah (500 g)', 'Tomat merah matang, segar untuk sambal, sup, dan lalapan.', 10000, 30, 'Sayuran', true],
                ['kentang', 'Kentang (1 kg)', 'Kentang segar ukuran sedang, cocok untuk sup, balado, dan kentang goreng.', 18000, 45, 'Sayuran', true],
                ['cabai', 'Cabai Merah Keriting (250 g)', 'Cabai merah keriting segar dan pedas sedang, untuk sambal dan bumbu masakan.', 22000, 20, 'Bumbu', true],
                ['bawangmerah', 'Bawang Merah (500 g)', 'Bawang merah pilihan, kering dan wangi, bumbu dasar hampir semua masakan.', 24000, 38, 'Bumbu', true],
                ['bawangputih', 'Bawang Putih (250 g)', 'Bawang putih siung besar, kering dan harum untuk bumbu tumisan.', 12000, 30, 'Bumbu', true],
                ['jahe', 'Jahe (250 g)', 'Jahe segar untuk bumbu masakan dan wedang jahe.', 9000, 25, 'Bumbu', true],
                ['terong', 'Terong Ungu (500 g)', 'Terong ungu panjang segar, enak dibalado, digoreng, atau ditumis.', 8000, 4, 'Sayuran', true],
            ],
        ],
        [
            'email' => 'pedagang.daging@peukanrumoh.com',
            'nama' => 'Hasan Basri',
            'phone' => '081277700002',
            'alamat' => 'Pasar Aceh, Los Daging dan Ikan No. 12, Banda Aceh',
            'toko' => 'Lapak Daging dan Ikan Pak Hasan',
            'deskripsi' => 'Daging, ayam, ikan laut, dan lauk protein segar, dipotong sesuai permintaan.',
            'riwayat' => 10,
            'return' => 5,
            'ulasan' => 6,
            'produk' => [
                ['sapi', 'Daging Sapi Has (500 g)', 'Daging sapi bagian has segar, empuk dan rendah lemak. Cocok untuk rendang, semur, dan sate.', 68000, 15, 'Daging', true],
                ['ayam', 'Ayam Potong Utuh (1 ekor, sekitar 1 kg)', 'Ayam potong segar, sudah dibersihkan. Cocok untuk goreng, opor, dan ayam bakar.', 38000, 20, 'Daging', true],
                ['kembung', 'Ikan Kembung Segar (1 kg)', 'Ikan kembung segar yang disimpan di atas es. Enak digoreng atau dibumbu kuning.', 35000, 18, 'Ikan', true],
                ['tongkol', 'Ikan Tongkol Segar (1 kg)', 'Ikan tongkol segar, daging padat. Cocok untuk pindang, balado, dan gulai.', 32000, 14, 'Ikan', true],
                ['nila', 'Ikan Nila Segar (1 kg)', 'Ikan nila segar, daging tebal dan gurih. Enak digoreng atau dibakar.', 30000, 22, 'Ikan', true],
                ['udang', 'Udang Kupas Segar (500 g)', 'Udang segar yang sudah dikupas dan dibersihkan, siap ditumis atau digoreng tepung.', 55000, 9, 'Ikan', true],
                ['cumi', 'Cumi-cumi Segar (500 g)', 'Cumi-cumi segar, bersih dan lembut. Cocok untuk cumi goreng tepung dan cumi saus tiram.', 48000, 0, 'Ikan', true],
                ['telur', 'Telur Ayam Negeri (10 butir)', 'Telur ayam negeri ukuran sedang, kulit bersih, dikemas dalam tray anti pecah.', 27000, 60, 'Protein', true],
                ['tahu', 'Tahu Putih (10 potong)', 'Tahu putih segar dibuat hari ini, tekstur padat. Cocok digoreng atau dibacem.', 10000, 40, 'Protein', true],
                ['tempe', 'Tempe Goreng (10 potong)', 'Tempe goreng renyah dari kedelai pilihan, siap dimakan atau jadi lauk.', 12000, 25, 'Protein', true],
            ],
        ],
        [
            'email' => 'pedagang.buah@peukanrumoh.com',
            'nama' => 'Ratna Dewi',
            'phone' => '081277700003',
            'alamat' => 'Pasar Lamdingin, Kios No. 3, Banda Aceh',
            'toko' => 'Kios Buah dan Sembako Bu Ratna',
            'deskripsi' => 'Buah segar musiman dan kebutuhan pokok dapur dengan harga pasar.',
            'riwayat' => 10,
            'return' => 5,
            'ulasan' => 6,
            'produk' => [
                ['pisang', 'Pisang Matang (1 sisir)', 'Pisang matang manis, satu sisir berisi sekitar 10 buah. Cocok untuk dimakan langsung atau digoreng.', 18000, 30, 'Buah', true],
                ['jeruk', 'Jeruk Keprok (1 kg)', 'Jeruk keprok segar, kulit mudah dikupas dan rasanya manis segar.', 28000, 26, 'Buah', true],
                ['apel', 'Apel Merah (1 kg)', 'Apel merah segar, renyah dan manis. Satu kilogram berisi sekitar 4 sampai 5 buah.', 35000, 20, 'Buah', true],
                ['mangga', 'Mangga Harum Manis (1 kg)', 'Mangga harum manis matang pohon, daging tebal dan manis, bijinya kecil.', 30000, 16, 'Buah', true],
                ['pepaya', 'Pepaya California (1 buah)', 'Pepaya California matang, daging merah oranye yang manis dan lembut.', 15000, 12, 'Buah', false],
                ['beras', 'Beras Putih Premium (5 kg)', 'Beras putih premium, pulen dan wangi. Kemasan karung 5 kg.', 78000, 40, 'Sembako', true],
                ['gula', 'Gula Pasir (1 kg)', 'Gula pasir putih bersih untuk masak dan minuman, kemasan 1 kg.', 17000, 55, 'Sembako', true],
                ['garam', 'Garam Dapur (500 g)', 'Garam dapur halus beryodium untuk bumbu masakan sehari-hari, kemasan 500 g.', 5000, 70, 'Sembako', true],
                ['kecap', 'Kecap Manis (275 ml)', 'Kecap manis kemasan botol kaca 275 ml, untuk nasi goreng, sate, dan semur.', 14000, 3, 'Sembako', true],
                ['kelapa', 'Kelapa Tua (1 butir)', 'Kelapa tua segar, cocok untuk santan, kelapa parut, dan bumbu kuah.', 9000, 45, 'Sembako', true],
            ],
        ],
    ];

    private int $urutan = 0;

    private string $kataSandi = 'password';

    public function run(): void
    {
        $sandi = getenv('SEED_PASSWORD') ?: null;

        if (app()->isProduction() && ! $sandi) {
            $this->command?->warn('Seeder akun uji dilewati di produksi. Isi SEED_PASSWORD kalau memang ingin menjalankannya.');

            return;
        }

        if (User::where('email', self::PEDAGANG[0]['email'])->exists()) {
            $this->command?->warn('Data pasar sudah ada, dilewati.');

            return;
        }

        $this->kataSandi = $sandi ?: 'password';

        Model::withoutEvents(function () {
            $kurir = $this->akun('kurir@peukanrumoh.com', 'Kurir Satu', 'kurir', ['phone' => '081234567892', 'address' => 'Banda Aceh']);
            $kurirDua = $this->akun('kurir2@peukanrumoh.com', 'Kurir Dua', 'kurir', ['phone' => '081234567894', 'address' => 'Banda Aceh']);
            $pembeli = $this->pembeli();

            foreach (self::PEDAGANG as $data) {
                $pedagang = $this->akun($data['email'], $data['nama'], 'pedagang', [
                    'phone' => $data['phone'],
                    'address' => $data['alamat'],
                    'store_name' => $data['toko'],
                    'store_description' => $data['deskripsi'],
                ]);
                $produk = $this->produk($pedagang, $data['produk']);

                $aktif = $this->pesananBerjalan($pedagang, $pembeli, $produk, $kurir, $kurirDua);
                $selesai = $this->pesananSelesai($pedagang, $pembeli, $produk, $kurir, $data['riwayat']);
                $returns = $this->returns($selesai, $kurir, $kurirDua, $data['return']);
                $this->ulasan($selesai, $data['ulasan']);
                $this->percakapan($pedagang, $pembeli, $kurir, $kurirDua, $aktif, $selesai);
                $this->notifikasi($pedagang, $aktif, $selesai, $returns);
            }
        });

        $this->command?->info('Data pasar dibuat: 3 pedagang, 30 produk, 2 kurir, 4 pembeli.');
    }

    private function akun(string $email, string $nama, string $peran, array $lain = []): User
    {
        return Model::unguarded(fn () => User::create($lain + [
            'email' => $email,
            'name' => $nama,
            'password' => Hash::make($this->kataSandi),
            'role' => $peran,
            'is_approved' => true,
            'email_verified_at' => now(),
        ]));
    }

    /** @return array<string, User> */
    private function pembeli(): array
    {
        $hasil = [];
        foreach (['ilham' => 'Muhammad Ilham', 'siti' => 'Siti Rahmah', 'nurul' => 'Nurul Aini', 'fajar' => 'Fajar Maulana'] as $kunci => $nama) {
            $hasil[$kunci] = $this->akun("pembeli.{$kunci}@peukanrumoh.com", $nama, 'pembeli', [
                'phone' => '0812345' . str_pad((string) (6000 + count($hasil)), 4, '0', STR_PAD_LEFT),
                'address' => self::ALAMAT[count($hasil) % 4],
            ]);
        }

        return $hasil;
    }

    /** @return Product[] urut sesuai katalog */
    private function produk(User $pedagang, array $katalog): array
    {
        $hasil = [];
        foreach ($katalog as [$berkas, $nama, $deskripsi, $harga, $stok, $kategori, $aktif]) {
            $tujuan = "products/{$berkas}.jpg";
            Storage::disk('public')->put($tujuan, file_get_contents(database_path("seeders/images/produk/{$berkas}.jpg")));

            $hasil[] = Product::create([
                'user_id' => $pedagang->id,
                'name' => $nama,
                'description' => $deskripsi,
                'price' => $harga,
                'stock' => $stok,
                'category' => $kategori,
                'image' => $tujuan,
                'is_active' => $aktif,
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
        $order->setAttribute('nama_barang', $item[0][0]->name);
        $order->setAttribute('foto_barang', $item[0][0]->image);

        return $order;
    }

    /** @return array<string, Order> */
    private function pesananBerjalan(User $pedagang, array $pembeli, array $p, User $kurir, User $kurirDua): array
    {
        $jam = fn (int $n) => now()->subHours($n);
        $o = [];

        $o['paid_hampir_lewat'] = $this->buatPesanan($pedagang, $pembeli['ilham'], 'paid', [[$p[0], 2]], ['paid_at' => $jam(44)]);
        $o['paid_a'] = $this->buatPesanan($pedagang, $pembeli['siti'], 'paid', [[$p[1], 1], [$p[2], 1]], ['paid_at' => $jam(20)]);
        $o['paid_b'] = $this->buatPesanan($pedagang, $pembeli['nurul'], 'paid', [[$p[3], 3]], ['paid_at' => $jam(2)]);
        $o['paid_c'] = $this->buatPesanan($pedagang, $pembeli['fajar'], 'paid', [[$p[4], 1]], ['paid_at' => $jam(1)], ['notes' => 'Tolong dipilihkan yang bagus.']);

        $o['proses_hampir_lewat'] = $this->buatPesanan($pedagang, $pembeli['siti'], 'processing', [[$p[5], 1]], ['paid_at' => $jam(30), 'processed_at' => $jam(21)]);
        $o['proses'] = $this->buatPesanan($pedagang, $pembeli['ilham'], 'processing', [[$p[6], 2]], ['paid_at' => $jam(6), 'processed_at' => $jam(3)]);

        $o['siap_a'] = $this->buatPesanan($pedagang, $pembeli['ilham'], 'ready_pickup', [[$p[7], 1]], [
            'paid_at' => $jam(12), 'processed_at' => $jam(9), 'kurir_id' => $kurir->id, 'kurir_assigned_at' => $jam(5),
        ]);
        $o['siap_b'] = $this->buatPesanan($pedagang, $pembeli['siti'], 'ready_pickup', [[$p[8], 4]], [
            'paid_at' => $jam(8), 'processed_at' => $jam(5), 'kurir_id' => $kurirDua->id, 'kurir_assigned_at' => $jam(2),
        ]);

        $o['dikirim'] = $this->buatPesanan($pedagang, $pembeli['nurul'], 'shipped', [[$p[9], 2]], [
            'paid_at' => $jam(26), 'processed_at' => $jam(22), 'kurir_id' => $kurir->id, 'kurir_assigned_at' => $jam(20), 'picked_up_at' => $jam(3),
        ]);

        $o['tiba_a'] = $this->buatPesanan($pedagang, $pembeli['fajar'], 'delivered', [[$p[3], 3]], [
            'paid_at' => $jam(72), 'processed_at' => $jam(68), 'kurir_id' => $kurir->id, 'kurir_assigned_at' => $jam(64),
            'picked_up_at' => $jam(40), 'delivered_at' => $jam(26),
        ]);
        $o['tiba_b'] = $this->buatPesanan($pedagang, $pembeli['nurul'], 'delivered', [[$p[2], 2]], [
            'paid_at' => $jam(96), 'processed_at' => $jam(90), 'kurir_id' => $kurirDua->id, 'kurir_assigned_at' => $jam(86),
            'picked_up_at' => $jam(60), 'delivered_at' => $jam(50),
        ]);

        $o['batal_a'] = $this->buatPesanan($pedagang, $pembeli['fajar'], 'cancelled', [[$p[1], 2]], ['paid_at' => $jam(24 * 4)], [
            'cancel_reason' => 'Tidak diproses pedagang. Dana dikembalikan (simulasi).',
        ]);
        $o['batal_b'] = $this->buatPesanan($pedagang, $pembeli['ilham'], 'cancelled', [[$p[0], 1]], ['paid_at' => $jam(24 * 6), 'processed_at' => $jam(24 * 6 - 1)], [
            'cancel_reason' => 'Tidak disiapkan pedagang sampai batas waktu. Dana dikembalikan (simulasi).',
        ]);

        return $o;
    }

    /** @return Order[] urut dari yang terbaru */
    private function pesananSelesai(User $pedagang, array $pembeli, array $p, User $kurir, int $jumlah): array
    {
        $hariLalu = array_slice([3, 4, 5, 6, 8, 9, 10, 15, 22, 30, 45, 55, 70, 80, 95, 115, 130, 150, 160, 185, 215, 245], 0, $jumlah);
        $namaPembeli = array_keys($pembeli);

        $hasil = [];
        foreach ($hariLalu as $i => $hari) {
            $dibayar = now()->subDays($hari)->setTime(9 + $i % 8, 15 * ($i % 4));
            $item = [[$p[$i % 10], 1 + $i % 3]];
            if ($i % 2 === 0) {
                $item[] = [$p[($i + 3) % 10], 1];
            }

            $hasil[] = $this->buatPesanan($pedagang, $pembeli[$namaPembeli[$i % 4]], 'completed', $item, [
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

    /** @return ProductReturn[] */
    private function returns(array $selesai, User $kurir, User $kurirDua, int $jumlah): array
    {
        $jam = fn (float $n) => now()->subMinutes((int) ($n * 60));

        $baris = [
            ['refund', 'pending', 'Barang tidak segar dan sebagian busuk saat diterima.', ['created_at' => $jam(6)]],
            ['replacement', 'pending', 'Jumlah barang kurang dari yang dipesan.', ['created_at' => $jam(68)]],
            ['refund', 'pickup', 'Kemasan bocor, barang basah semua.', ['created_at' => $jam(30), 'approved_at' => $jam(5), 'kurir_id' => $kurir->id]],
            ['replacement', 'delivering', 'Barang yang dikirim tidak sesuai pesanan.', ['created_at' => $jam(40), 'approved_at' => $jam(26), 'picked_up_at' => $jam(3), 'kurir_id' => $kurir->id]],
            ['refund', 'received', 'Barang rusak saat sampai.', [
                'created_at' => $jam(72), 'approved_at' => $jam(60), 'picked_up_at' => $jam(30), 'received_at' => $jam(4), 'kurir_id' => $kurir->id,
            ]],
            ['replacement', 'received', 'Sebagian barang busuk.', [
                'created_at' => $jam(80), 'approved_at' => $jam(70), 'picked_up_at' => $jam(30), 'received_at' => $jam(6), 'kurir_id' => $kurirDua->id,
            ]],
            ['replacement', 'replacement_shipping', 'Ukuran barang jauh lebih kecil dari yang dipesan.', [
                'created_at' => $jam(100), 'approved_at' => $jam(90), 'picked_up_at' => $jam(60), 'received_at' => $jam(30), 'replacement_shipped_at' => $jam(5),
                'kurir_id' => $kurir->id, 'replacement_kurir_id' => $kurirDua->id,
            ]],
            ['replacement', 'replacement_delivered', 'Barang pecah dan rusak di dalam kemasan.', [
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
            ['replacement', 'completed', 'Barang cacat sejak dikemas.', [
                'created_at' => $jam(240), 'approved_at' => $jam(230), 'picked_up_at' => $jam(200), 'received_at' => $jam(170), 'replacement_shipped_at' => $jam(150),
                'replacement_delivered_at' => $jam(110), 'completed_at' => $jam(100), 'kurir_id' => $kurir->id, 'replacement_kurir_id' => $kurirDua->id,
            ]],
            ['refund', 'rejected', 'Barang tidak sesuai selera.', ['created_at' => $jam(260), 'rejection_notes' => 'Alasan tidak termasuk kerusakan atau ketidaksesuaian barang.']],
        ];

        $hasil = [];
        foreach (array_slice($baris, 0, $jumlah) as $i => [$jenis, $status, $alasan, $waktu]) {
            $order = $selesai[$i];

            $hasil[] = ProductReturn::forceCreate($waktu + [
                'user_id' => $order->user_id,
                'order_id' => $order->id,
                'reason' => $alasan,
                'evidence' => $order->foto_barang,
                'type' => $jenis,
                'status' => $status,
                'updated_at' => $waktu['created_at'],
            ]);
        }

        return $hasil;
    }

    private function ulasan(array $selesai, int $jumlah): void
    {
        $bintang = array_slice([5, 4, 5, 3, 5, 1, 4, 5, 2, 5, 4, 3, 5, 4], 0, $jumlah);
        $komentar = [
            5 => ['Segar dan rapi, pengiriman cepat.', 'Langganan terus, selalu bagus.', 'Kualitas konsisten, harga wajar.'],
            4 => ['Bagus, hanya kemasan agak penyok.', 'Barang sesuai, pengiriman agak lama.'],
            3 => ['Standar saja, ada sebagian yang kurang segar.'],
            2 => ['Isinya kurang dari jumlah pesanan.'],
            1 => ['Barang kurang segar dan tidak sesuai harapan.'],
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
        $kirim($ilham, $pedagang, "Halo kak, pesanan {$aktif['paid_hampir_lewat']->nama_barang} saya sudah dibayar. Kapan dikirim?", 120, true, $aktif['paid_hampir_lewat']);
        $kirim($pedagang, $ilham, 'Halo Kak Ilham, pesanan segera diproses hari ini.', 110, true);
        $kirim($ilham, $pedagang, 'Baik kak, ditunggu ya. Mohon dipilihkan yang bagus.', 25, false, $aktif['paid_hampir_lewat']);

        $siti = $pembeli['siti'];
        $kirim($siti, $pedagang, 'Terima kasih, barangnya sudah sampai dengan baik.', 1440, true, $selesai[2]);
        $kirim($pedagang, $siti, 'Sama-sama Kak Siti, ditunggu pesanan berikutnya.', 1430, true);

        $kirim($pembeli['nurul'], $pedagang, trim(str_repeat('Mohon dicek kembali jumlah barang pada pesanan saya. ', 36)), 240, false, $selesai[1]);

        $fajar = $pembeli['fajar'];
        $kirim($fajar, $pedagang, "Kak, pesanan {$aktif['tiba_a']->nama_barang} saya sudah sampai tapi belum sempat saya konfirmasi.", 600, true, $aktif['tiba_a']);
        $kirim($pedagang, $fajar, 'Siap Kak, silakan dikonfirmasi lewat aplikasi kalau sudah diterima.', 590, true);

        $kirim($pembeli['siti'], $pedagang, 'Apakah pesanan saya bisa dikirim sore ini?', 15, false, $aktif['proses_hampir_lewat']);

        $kirim($kurir, $pedagang, 'Saya sudah dekat kios, paketnya sudah siap diambil?', 90, true, $aktif['siap_a']);
        $kirim($pedagang, $kurir, 'Sudah siap Pak, silakan ambil di meja depan.', 85, true);
        $kirim($kurir, $pedagang, 'Baik, saya sampai 10 menit lagi.', 8, false, $aktif['siap_a']);

        $kirim($pedagang, $kurirDua, 'Pak, paketnya sudah dikemas, bisa diambil kapan?', 50, true, $aktif['siap_b']);
    }

    private function notifikasi(User $pedagang, array $aktif, array $selesai, array $returns): void
    {
        $daftar = [
            ['Pesanan baru', "Pesanan #{$aktif['paid_c']->id} sudah dibayar dan menunggu diproses.", "/pedagang/orders/{$aktif['paid_c']->id}", 60, false],
            ['Pesanan baru', "Pesanan #{$aktif['paid_b']->id} sudah dibayar dan menunggu diproses.", "/pedagang/orders/{$aktif['paid_b']->id}", 120, false],
            ['Permintaan return baru', "Return #{$returns[0]->id} menunggu keputusan Anda.", "/pedagang/returns/{$returns[0]->id}", 360, false],
            ['Barang return diterima', "Return #{$returns[4]->id} sudah sampai. Kirim barang pengganti atau pengembalian uang.", "/pedagang/returns/{$returns[4]->id}", 240, false],
            ['Pesanan baru', "Pesanan #{$aktif['paid_a']->id} sudah dibayar dan menunggu diproses.", "/pedagang/orders/{$aktif['paid_a']->id}", 1200, true],
            ['Pesanan baru', "Pesanan #{$aktif['proses']->id} sudah dibayar dan menunggu diproses.", "/pedagang/orders/{$aktif['proses']->id}", 2000, true],
            ['Permintaan return baru', "Return #{$returns[1]->id} menunggu keputusan Anda.", "/pedagang/returns/{$returns[1]->id}", 4300, true],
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
}
