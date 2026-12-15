@extends('layouts.app')

@section('title', 'Belanja pasar dari rumah')

@section('cover')
    <div class="hero">
        <div>
            <h1>Belanja pasar dari rumah</h1>
            <p>Pesan dari pedagang pasar, diantar kurir.</p>
            <form action="{{ route('shop.index') }}" method="GET" class="search">
                <input type="search" name="search" placeholder="Mau masak apa hari ini?" aria-label="Cari produk">
                <button type="submit" class="btn">Cari</button>
            </form>
        </div>
        <div class="orbit" aria-hidden="true">
            @foreach (['tahu', 'tomat', 'wortel'] as $foto)
                <img src="{{ asset("images/pasar/$foto.jpg") }}" alt="">
            @endforeach
        </div>
    </div>
@endsection

@section('content')
    <div class="gap"></div>
    <x-kategori :kategori="$kategori" />
    <h2 class="h2">Produk terbaru</h2>
    @if ($produk->isEmpty())
        <p class="sub">Belum ada produk yang dijual.</p>
    @else
        <div class="shelf">
            @foreach ($produk as $item)
                <x-produk :produk="$item" />
            @endforeach
        </div>
    @endif

    @if (\App\Http\Controllers\UnduhAplikasiController::tersedia())
        <section class="aplikasi" id="aplikasi" aria-labelledby="judul-aplikasi">
            <div>
                <h2 id="judul-aplikasi">Jualan dari pasar, <em>kelola dari HP</em></h2>
                <p class="lead">Aplikasi Android untuk pedagang Peukan Rumoh. Pesanan, stok, dan pesan pembeli ada di genggaman.</p>
                <ul class="bisa">
                    <li><div>Terima dan proses pesanan<span>Konfirmasi, kemas, lalu serahkan ke kurir.</span></div></li>
                    <li><div>Atur produk dan stok<span>Ubah harga dan foto tanpa buka laptop.</span></div></li>
                    <li><div>Tetap terbaca saat sinyal hilang<span>Data yang sudah dimuat bisa dibuka tanpa internet.</span></div></li>
                </ul>
                <div class="aksi">
                    <a href="{{ route('apk.unduh') }}" class="btn btn-unduh"><x-ikon nama="unduh" /> Unduh APK</a>
                    <span class="ukuran-apk">Android<br>{{ \App\Http\Controllers\UnduhAplikasiController::ukuran() }}</span>
                </div>
                <p class="pasang">Setelah terunduh, buka berkasnya. Kalau HP menolak, izinkan pemasangan dari browser lewat Pengaturan.</p>
            </div>
            <div class="ponsel-wrap" aria-hidden="true">
                <img class="foto-bulat" src="{{ asset('images/pasar/pisang.jpg') }}" alt="">
                <div class="ponsel">
                    <header><small>Peukan Rumoh Pedagang</small><b>Pesanan masuk</b></header>
                    <div class="baris"><img src="{{ asset('images/pasar/tahu.jpg') }}" alt=""><div><b>Tahu putih</b><small>2 pesanan</small></div><span class="chip">Perlu diproses</span></div>
                    <div class="baris"><img src="{{ asset('images/pasar/tomat.jpg') }}" alt=""><div><b>Tomat segar</b><small>1 pesanan</small></div><span class="chip ok">Dikemas</span></div>
                    <div class="baris"><img src="{{ asset('images/pasar/wortel.jpg') }}" alt=""><div><b>Wortel</b><small>3 pesanan</small></div><span class="chip">Perlu diproses</span></div>
                    <div class="baris"><img src="{{ asset('images/pasar/minyak.jpg') }}" alt=""><div><b>Minyak goreng</b><small>1 pesanan</small></div><span class="chip ok">Dikirim</span></div>
                    <footer><span>Beranda</span><span class="on">Pesanan</span><span>Produk</span><span>Pesan</span></footer>
                </div>
                <img class="foto-bulat bawah" src="{{ asset('images/pasar/tomat.jpg') }}" alt="">
            </div>
        </section>
    @endif
@endsection
