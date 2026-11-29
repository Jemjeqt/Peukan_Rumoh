@extends('layouts.app')

@section('title', 'Beranda')

@section('cover')
    <div class="hero">
        <div>
            <h1>Mau masak apa<br>hari ini?</h1>
            <p>Bahan segar dari pedagang pasar, diantar kurir.</p>
            <form action="{{ route('shop.index') }}" method="GET" class="search">
                <input type="search" name="search" placeholder="Cari nama atau deskripsi produk" aria-label="Cari produk">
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

@section('lead')
    @if ($pesananBerjalan)
        <div class="pill-card">
            <div>
                <b>Pesanan #{{ $pesananBerjalan->id }}: {{ $pesananBerjalan->status_label }}</b>
                <span>{{ $pesananBerjalan->items->first()?->product?->pedagang?->store_name }}</span>
            </div>
            <x-tahapan-pesanan :status="$pesananBerjalan->status" ringkas />
            <a href="{{ route('pembeli.orders.show', $pesananBerjalan) }}" class="btn btn-sm">Lacak</a>
        </div>
    @endif
@endsection

@section('content')
    <div class="gap"></div>
    <x-kategori :kategori="$kategori" />

    <h2 class="h2">Baru datang di pasar</h2>
    @if ($produk->isEmpty())
        <p class="sub">Belum ada produk yang dijual.</p>
    @else
        <div class="shelf">
            @foreach ($produk as $item)
                <x-produk :produk="$item" />
            @endforeach
        </div>
    @endif

    @if ($pedagang->isNotEmpty())
        <h2 class="h2">Pedagang di pasar</h2>
        <div class="shelf">
            @foreach ($pedagang as $toko)
                <div class="seller">
                    <span class="avatar">
                        @if ($toko->store_logo)
                            <img src="{{ asset('storage/' . $toko->store_logo) }}" alt="">
                        @else
                            {{ mb_strtoupper(mb_substr($toko->store_name ?? $toko->name, 0, 2)) }}
                        @endif
                    </span>
                    <div>
                        <b>{{ $toko->store_name ?? $toko->name }}</b>
                        <span>{{ Str::limit($toko->store_description, 60) }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
