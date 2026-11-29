@extends('layouts.dashboard')

@section('title', 'Produk')
@section('page_title', 'Daganganmu')
@section('page_subtitle', $products->total() . ' produk')
@section('header_actions')
    <a href="{{ route('pedagang.products.create') }}" class="btn">Tambah produk</a>
@endsection

@section('content')
    <form method="GET" class="filters">
        <select name="category" class="input" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
            @endforeach
        </select>
        <div class="search">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama produk" aria-label="Cari nama produk">
            <button type="submit" class="btn btn-sm">Cari</button>
        </div>
    </form>

    @if ($products->isEmpty())
        @if (request('search') || request('category'))
            <x-kosong ikon="cari" judul="Belum ketemu">
                Coba kata atau kategori lain.
                <x-slot:aksi><a href="{{ route('pedagang.products.index') }}" class="btn btn-ghost">Hapus filter</a></x-slot:aksi>
            </x-kosong>
        @else
            <x-kosong ikon="kotak" judul="Belum ada dagangan">
                Tambah produk pertama supaya tampil di katalog.
                <x-slot:aksi><a href="{{ route('pedagang.products.create') }}" class="btn">Tambah produk</a></x-slot:aksi>
            </x-kosong>
        @endif
    @else
        <div class="table-wrap">
            @include('pedagang.products.partials.table', ['products' => $products])
        </div>
        {{ $products->withQueryString()->links('partials.pagination') }}
    @endif
@endsection
