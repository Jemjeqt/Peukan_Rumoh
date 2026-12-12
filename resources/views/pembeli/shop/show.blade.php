@extends('layouts.app')

@section('title', $product->name)
@section('page_class', 'detail-page')

@section('content')
    <div class="detail">
        <x-foto :produk="$product" class="shot" />
        <div class="info">
            <div class="sub">
                <a href="{{ route('shop.index') }}">Belanja</a> /
                <a href="{{ route('shop.index', ['category' => $product->category]) }}">{{ $product->category }}</a>
            </div>
            <h1>{{ $product->name }}</h1>
            <div class="meta">
                @if ($reviewCount)
                    <span><span class="gold">★</span> {{ number_format($avgRating, 1, ',', '.') }} ({{ $reviewCount }} ulasan)</span>
                @endif
                <span>{{ $soldCount }} terjual</span>
                <span>{{ $product->stock > 0 ? 'Stok ' . $product->stock : 'Stok habis' }}</span>
            </div>
            <div class="big"><x-rupiah :nilai="$product->price" /></div>
            @if ($product->description)
                <p>{{ $product->description }}</p>
            @endif

            @if ($product->stock > 0 && auth()->user()->isPembeli())
                <form action="{{ route('cart.add', $product) }}" method="POST" class="buyline form-beli">
                    @csrf
                    <div class="stepper">
                        <button type="button" aria-label="Kurangi" onclick="this.nextElementSibling.stepDown()">−</button>
                        <input type="number" name="quantity" value="1" min="1" max="{{ $product->stock }}" aria-label="Jumlah">
                        <button type="button" aria-label="Tambah" onclick="this.previousElementSibling.stepUp()">+</button>
                    </div>
                    <button type="submit" class="btn">Tambah ke keranjang</button>
                </form>
            @endif

            <div class="seller">
                <span class="avatar">
                    @if ($product->pedagang->store_logo)
                        <img src="{{ asset('storage/' . $product->pedagang->store_logo) }}" alt="">
                    @else
                        {{ mb_strtoupper(mb_substr($product->pedagang->store_name ?? $product->pedagang->name, 0, 2)) }}
                    @endif
                </span>
                <div>
                    <b>{{ $product->pedagang->store_name ?? $product->pedagang->name }}</b>
                    <span>{{ Str::limit($product->pedagang->store_description, 60) }}</span>
                </div>
                @if (auth()->id() !== $product->user_id)
                    <a href="{{ route('chat.show', ['user' => $product->user_id, 'product_id' => $product->id]) }}" class="btn btn-ghost btn-sm">Chat penjual</a>
                @endif
            </div>
        </div>
    </div>

    <div class="page">
        <h2 class="h2">Ulasan pembeli</h2>
        <div class="shelf">
            @forelse ($product->reviews->take(5) as $review)
                <div class="quote">
                    @if ($review->comment)
                        <q>{{ $review->comment }}</q>
                    @endif
                    <span><span class="stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span> {{ $review->user->name ?? 'Anonim' }}, {{ $review->created_at->diffForHumans() }}</span>
                    @if ($review->reply)
                        <div class="reply">
                            <b>Balasan toko</b>
                            <p>{{ $review->reply }}</p>
                        </div>
                    @endif
                </div>
            @empty
                <p class="sub">Belum ada ulasan untuk produk ini.</p>
            @endforelse
        </div>

        @if ($relatedProducts->isNotEmpty())
            <h2 class="h2">Produk lain di {{ $product->category }}</h2>
            <div class="shelf">
                @foreach ($relatedProducts as $related)
                    <x-produk :produk="$related" />
                @endforeach
            </div>
        @endif
    </div>
@endsection
