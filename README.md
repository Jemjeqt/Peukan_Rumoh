# Peukan Rumoh

Platform e-commerce multi-peran untuk pasar tradisional. Pedagang pasar dapat membuka toko online, pembeli memesan dan melacak kiriman, dan kurir mengambil dan mengantar pesanan. Verifikasi akun dan pengawasan transaksi dijalankan otomatis oleh sistem.

Aplikasi web dibangun dengan Laravel 13 (Blade + CSS biasa), disertai REST API ber-Sanctum untuk aplikasi mobile Flutter.

## Tujuan

Mendekatkan pedagang pasar dengan pembeli lewat satu aplikasi: pesanan, pembayaran (simulasi), pengiriman oleh kurir, dan pengembalian barang tercatat dari awal sampai selesai.

## Tim

| Nama | Peran |
|---|---|
| Azhar Khairu Hafidz | Modul Pedagang |
| Nashrullah Al Himni Rusydi| Modul Kurir |

Anggota lain menambahkan nama dan perannya sendiri lewat pull request.

## Peran pengguna

| Peran | Akses | Pekerjaan utama |
|---|---|---|
| Pedagang | `/pedagang` | Kelola produk, proses pesanan, tangani pengembalian, baca ulasan, ekspor laporan penjualan |
| Kurir | `/kurir` | Ambil pesanan siap kirim, antar ke pembeli, ambil barang retur, lihat riwayat |
| Pembeli | `/` | Cari produk, keranjang, checkout, lacak pesanan, ulasan, ajukan pengembalian |

Akun pedagang dan kurir aktif otomatis (`is_approved`) setelah email terverifikasi, nomor telepon dan alamat terisi, serta khusus pedagang nama dan deskripsi toko terisi.

## Pemantauan otomatis

Semua aturan ada di `app/Support/Pemantau.php`, dengan angka batas di `config/pemantauan.php`.

| Kondisi | Tindakan |
|---|---|
| Produk tanpa foto, harga 0, deskripsi kurang dari 20 karakter, atau memuat kata terlarang | Produk dinonaktifkan sampai diperbaiki |
| Rata-rata rating pedagang di bawah 2,5 dari minimal 10 ulasan | Toko ditangguhkan 7 hari |
| Pesanan belum dibayar 24 jam | Dibatalkan, stok kembali |
| Pesanan dibayar tetapi belum diproses 48 jam | Dibatalkan, pedagang mendapat 1 pelanggaran |
| Pesanan diantar tetapi belum dikonfirmasi 3 hari | Selesai otomatis |
| Pesanan belum diambil kurir 24 jam | Dialihkan, kurir mendapat 1 pelanggaran |
| Return belum direspons 3 hari | Disetujui otomatis |
| 3 pelanggaran dalam 30 hari | Akun ditangguhkan 7 hari |

Pedagang yang ditangguhkan produknya disembunyikan. Kurir yang ditangguhkan tidak mendapat tugas baru. Keduanya tetap menyelesaikan tugas yang sedang berjalan.

Aturan berbasis waktu berjalan tiap 10 menit lewat scheduler. Di lokal jalankan `php artisan schedule:work`. Di server tambahkan cron:

```bash
* * * * * cd /path/ke/proyek && php artisan schedule:run >> /dev/null 2>&1
```

Dengan `MAIL_MAILER=log`, link verifikasi email muncul di `storage/logs/laravel.log`. Pengiriman email asli membutuhkan SMTP.

## Fitur

**Toko dan produk**
- CRUD produk dengan gambar (maksimal 10 MB), kategori, harga, dan stok
- Katalog untuk pengguna yang sudah masuk, dengan pencarian dan filter kategori
- Stok menipis (5 atau kurang) tampil di dashboard pedagang

**Pesanan**
- Status pesanan: `pending`, `paid`, `processing`, `ready_pickup`, `shipped`, `delivered`, `completed`
- Kurir dengan tugas paling sedikit dipilih otomatis saat pesanan siap diambil
- Pembeli mengonfirmasi penerimaan, lalu memberi ulasan

**Pengembalian barang**
- Status retur: `pending`, `pickup`, `delivering`, `received`, `replacement_shipping`, `refund_sent`, `completed`, atau `rejected`
- Dua jenis penyelesaian: kirim barang pengganti atau kembalikan dana
- Bukti foto dan bukti transfer refund disimpan di `storage/app/public`

**Laporan**
- Dashboard penjualan, grafik 7 hari dan 6 bulan, produk terlaris
- Ekspor laporan penjualan bulanan ke PDF

**Pesan**
- Percakapan antar pengguna, dengan konteks produk atau pesanan. Konteks pesanan hanya tampil untuk pihak yang terlibat
- Tanpa server Reverb, pesan baru dicek tiap 5 detik

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Database | MySQL 8 |
| Tampilan web | Blade, CSS dan JavaScript tanpa framework |
| Autentikasi | Laravel Auth (web), Laravel Sanctum (API) |
| API | REST, dipakai aplikasi mobile Flutter |

## Menjalankan di lokal

Prasyarat: PHP 8.3+, Composer, MySQL 8, Git.

```bash
git clone https://github.com/Jemjeqt/Peukan_Rumoh.git
cd Peukan_Rumoh
composer install

cp .env.example .env
php artisan key:generate
```

Buat database `peukan_rumoh` di MySQL, sesuaikan `DB_USERNAME` dan `DB_PASSWORD` di `.env` bila perlu, lalu:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Aplikasi berjalan di `http://127.0.0.1:8000`. Tidak ada langkah build front-end: CSS ada di `public/css/peukan.css`.

Aktifkan OPcache di `php.ini` supaya halaman tidak lambat.

## Test

```bash
php artisan test
```

Test memakai SQLite di memori, jadi database MySQL tidak tersentuh. Skenario Selenium di `tests/blackbox` dibuat untuk tampilan lama dan belum disesuaikan.

## Akun demo

Dibuat oleh seeder, hanya untuk pengembangan lokal.

| Peran | Email | Kata sandi |
|---|---|---|
| Pedagang | pedagang@peukanrumoh.com | password |
| Kurir | kurir@peukanrumoh.com | password |
| Pembeli | pembeli@peukanrumoh.com | password |
| Pedagang kedua | pedagang2@peukanrumoh.com | password |

Seeder akun demo tidak berjalan di lingkungan produksi.

## API

Base URL `/api`. Endpoint publik:

| Metode | Endpoint | Keterangan |
|---|---|---|
| POST | `/register` | Daftar akun baru |
| POST | `/login` | Login, mengembalikan token Sanctum |
| GET | `/products` | Daftar produk |
| GET | `/products/{id}` | Detail produk |

Endpoint di dalam `auth:sanctum`:

| Metode | Endpoint | Keterangan |
|---|---|---|
| POST | `/logout` | Cabut token aktif |
| GET | `/user` | Profil pengguna yang login |
| PUT | `/user/profile` | Ubah profil |
| POST | `/user/avatar` | Unggah avatar |
| PUT | `/user/password` | Ubah kata sandi |
| POST/PUT/DELETE | `/products`, `/products/{id}` | Kelola produk (pedagang) |
| POST | `/products/{id}/image` | Unggah gambar produk |
| GET/POST/PUT/DELETE | `/cart` | Keranjang pembeli |
| GET/POST | `/orders` | Riwayat dan pembuatan pesanan |
| GET | `/orders/{id}` | Detail pesanan |
| POST | `/orders/{id}/payment` | Konfirmasi pembayaran |
| POST | `/orders/{id}/confirm-delivery` | Konfirmasi barang diterima |
| POST | `/orders/{id}/review` | Kirim ulasan |
| POST | `/orders/{id}/return` | Ajukan pengembalian |
| POST | `/orders/{id}/confirm-replacement` | Konfirmasi barang pengganti |
| POST | `/orders/{id}/confirm-refund` | Konfirmasi dana kembali |

Metode pembayaran yang diterima API: `cash`, `bank_transfer`, `e_wallet`. Pembayaran di aplikasi web masih berupa simulasi, belum terhubung payment gateway.

## Struktur folder

```
app/
├── Http/Controllers/
│   ├── Api/          REST API untuk mobile
│   ├── Auth/         Registrasi, login, reset kata sandi, verifikasi email
│   ├── Pembeli/      Katalog, keranjang, checkout, pesanan
│   ├── Pedagang/     Dashboard, produk, pesanan, retur, ulasan, laporan
│   ├── Kurir/        Dashboard, pengiriman, retur
│   └── ...           Beranda, profil, pesan (dipakai bersama)
├── Http/Middleware/  Pembatas akses per peran
├── Models/           Model Eloquent
├── Support/          Pemantauan otomatis dan pembatas login
└── Events/           Event pesan baru

resources/views/
├── layouts/          Rangka halaman: tamu, pembeli, panel kerja
├── components/       Komponen Blade bersama
├── partials/         Navigasi, pesan sistem, paginasi
├── pembeli/ pedagang/ kurir/
└── auth/ chat/ profile/

mobile/
└── pedagang/             Aplikasi Flutter Pedagang (satu folder per peran)

public/css/peukan.css     Seluruh gaya tampilan web
routes/                   web.php, api.php, channels.php, console.php
database/                 migrations, seeders, factories
.github/                  template issue, template pull request, workflow CI
tests/                    Feature (PHPUnit) dan blackbox (Selenium)
```

Proyek ini memakai struktur bawaan Laravel. Padanan struktur umum: kode sumber ada di `app/`, `resources/`, dan `routes/` (bukan `src/`), skema serta data awal di `database/`, dan aset di `public/`.

## Alur kerja

1. Tulis issue untuk setiap tugas.
2. Buat branch dari `main`: `feature/nama-fitur`, `fix/nama-bug`, `docs/nama-dokumen`, atau `refactor/nama-modul`.
3. Commit kecil dengan format `jenis: perubahan singkat` (`feat`, `fix`, `docs`, `style`, `refactor`, `test`, `chore`).
4. Buka pull request ke `main`, tunggu CI lolos dan review, lalu merge.

Jangan commit langsung ke `main`.

## Keamanan

- Proteksi CSRF pada seluruh form web
- Kata sandi di-hash dengan Bcrypt
- Middleware per peran: `pedagang`, `kurir`, `approved`
- Verifikasi email lewat tautan bertanda tangan untuk pedagang dan kurir, dan pembatasan percobaan registrasi
- Token Sanctum untuk API, dengan pencabutan saat logout
- Validasi tipe dan ukuran berkas unggahan

## Library dan alat bantu

- Library utama: Laravel, Laravel Sanctum, Laravel Reverb, barryvdh/laravel-dompdf. Daftar lengkap di `composer.json`.
- Dimuat dari layanan luar: font Plus Jakarta Sans dan IBM Plex Mono (Google Fonts), pusher-js (jsDelivr), serta foto produk contoh (Unsplash).
- Asisten AI (Claude) dipakai untuk membantu perancangan tampilan, penulisan kode, dan pengujian.

Lisensi MIT, sesuai `composer.json`.
