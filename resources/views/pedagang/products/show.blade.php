@extends('layouts.dashboard')

@section('title', $product->name)
@section('page_title', $product->name)
@section('page_subtitle', $product->category . ', dibuat ' . $product->created_at->translatedFormat('d M Y'))
@section('header_actions')
    <a href="{{ route('pedagang.products.index') }}" class="btn btn-ghost">Kembali ke daftar</a>
@endsection

@section('content')
    @if ($product->rejection_reason)
        <div class="gap"></div>
        <div class="flash bad">Ditahan sistem: {{ $product->rejection_reason }}</div>
    @endif
    <div class="duo flip">
        <x-foto :produk="$product" class="arch" />
        <div>
            <div class="big"><x-rupiah :nilai="$product->price" /></div>
            <span class="chip {{ $product->is_active ? 'ok' : '' }}">{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</span>
            <div class="facts">
                <div><b>{{ $totalSold }}</b>terjual</div>
                <div><b><x-rupiah :nilai="$totalRevenue" /></b>pendapatan</div>
                <div><b>{{ $product->stock }}</b>stok</div>
                <div><b>{{ $avgRating ? number_format($avgRating, 1, ',', '.') : '-' }}</b>rating</div>
            </div>
            <p>{{ $product->description }}</p>
            <div class="btns">
                <a href="{{ route('pedagang.products.edit', $product) }}" class="btn">Ubah produk</a>
                <form action="{{ route('pedagang.products.destroy', $product) }}" method="POST"
                    onsubmit="return confirm({{ Js::from('Hapus produk ' . $product->name . '? Tindakan ini tidak bisa dibatalkan.') }})">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Hapus produk</button>
                </form>
            </div>

            @if ($product->reviews->isNotEmpty())
                <h2 class="h2">Ulasan ({{ $product->reviews->count() }})</h2>
                @foreach ($product->reviews->take(5) as $review)
                    <x-ulasan :review="$review" />
                @endforeach
            @endif
        </div>
    </div>
@endsection
