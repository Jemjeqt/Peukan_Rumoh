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
@endsection
