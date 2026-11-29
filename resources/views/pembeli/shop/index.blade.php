@extends('layouts.app')

@section('title', 'Belanja')

@section('content')
    <div class="shop-wrap">
        <h1 class="h1">Isi pasar hari ini</h1>
        <p class="sub">{{ $products->total() }} produk {{ request('search') ? 'untuk "' . request('search') . '"' : 'tersedia' }}</p>

        <div class="filters">
            <a href="{{ route('shop.index', ['search' => request('search')]) }}" @class(['on' => !request('category')])>Semua</a>
            @foreach ($categories as $category)
                <a href="{{ route('shop.index', ['category' => $category, 'search' => request('search')]) }}" @class(['on' => request('category') === $category])>{{ $category }}</a>
            @endforeach
            <form action="{{ route('shop.index') }}" method="GET" class="search">
                @if (request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama atau deskripsi" aria-label="Cari produk">
                <button type="submit" class="btn btn-sm">Cari</button>
            </form>
        </div>

        @if ($products->isEmpty())
            <x-kosong ikon="cari" judul="Belum ketemu">
                Coba kata lain atau pilih kategori.
                <x-slot:aksi><a href="{{ route('shop.index') }}" class="btn btn-ghost">Hapus pencarian</a></x-slot:aksi>
            </x-kosong>
        @else
            <div class="products">
                @foreach ($products as $product)
                    <x-produk :produk="$product" />
                @endforeach
            </div>
            {{ $products->withQueryString()->links('partials.pagination') }}
        @endif
    </div>
@endsection
