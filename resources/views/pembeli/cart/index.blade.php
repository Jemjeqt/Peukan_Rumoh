@extends('layouts.app')

@section('title', 'Keranjang')

@section('content')
    @if ($cartItems->isEmpty())
        <x-kosong ikon="keranjang" judul="Keranjangmu masih kosong">
            Isi dengan bahan segar dari pasar.
            <x-slot:aksi><a href="{{ route('shop.index') }}" class="btn">Mulai belanja</a></x-slot:aksi>
        </x-kosong>
    @else
        @php($ongkir = \App\Models\Order::SHIPPING_COST * $storeCount)
        <div class="page narrow">
            <h1 class="h1">Keranjangmu <em>{{ $cartItems->count() }} produk</em></h1>
            <p class="sub">{{ $storeCount > 1 ? "Dari $storeCount toko, jadi $storeCount pesanan." : 'Dari satu toko, jadi satu pesanan.' }}</p>
            <div class="duo">
                <div>
                    @foreach ($cartItems->groupBy('product.user_id') as $barang)
                        <h2 class="h2">{{ $barang->first()->product->pedagang->store_name ?? $barang->first()->product->pedagang->name }}</h2>
                        @foreach ($barang as $item)
                            <div class="row">
                                <x-foto :produk="$item->product" class="thumb xl" />
                                <div class="t">
                                    <b>{{ $item->product->name }}</b>
                                    <span><x-rupiah :nilai="$item->product->price" />, stok {{ $item->product->stock }}</span>
                                </div>
                                <form action="{{ route('cart.update', $item) }}" method="POST" class="inline">
                                    @csrf
                                    <div class="stepper">
                                        <button type="submit" name="quantity" value="{{ $item->quantity - 1 }}" aria-label="Kurangi" @disabled($item->quantity <= 1)>−</button>
                                        <b aria-label="Jumlah">{{ $item->quantity }}</b>
                                        <button type="submit" name="quantity" value="{{ $item->quantity + 1 }}" aria-label="Tambah" @disabled($item->quantity >= $item->product->stock)>+</button>
                                    </div>
                                </form>
                                <form action="{{ route('cart.remove', $item) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                                <b><x-rupiah :nilai="$item->subtotal" /></b>
                            </div>
                        @endforeach
                    @endforeach
                    <form action="{{ route('cart.clear') }}" method="POST" class="btns" onsubmit="return confirm('Kosongkan semua isi keranjang?')">
                        @csrf
                        <button type="submit" class="btn btn-quiet btn-sm">Kosongkan keranjang</button>
                    </form>

                    @if ($tambahan->isNotEmpty())
                        <h2 class="h2">Sekalian dari toko yang sama</h2>
                        <div class="circles">
                            @foreach ($tambahan as $produk)
                                <figure>
                                    <a href="{{ route('shop.show', $produk) }}"><x-foto :produk="$produk" class="thumb" /></a>
                                    <b>{{ $produk->name }}</b>
                                    <x-rupiah :nilai="$produk->price" />
                                    <form action="{{ route('cart.add', $produk) }}" method="POST" class="form-beli">
                                        @csrf
                                        <button type="submit" class="btn btn-ghost btn-sm">Tambah</button>
                                    </form>
                                </figure>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="soft">
                    <span class="sub">Total belanja</span>
                    <div class="big"><x-rupiah :nilai="$total + $ongkir" /></div>
                    <div class="kv"><span>Subtotal produk</span><b><x-rupiah :nilai="$total" /></b></div>
                    <div class="kv"><span>Ongkos kirim</span><b><x-rupiah :nilai="$ongkir" /></b></div>
                    <a href="{{ route('checkout.index') }}" class="btn w">Lanjut ke checkout</a>
                </div>
            </div>
        </div>
    @endif
@endsection
