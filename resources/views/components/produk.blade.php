@props(['produk', 'beli' => true])
<div {{ $attributes->class('card-p') }}>
    <a href="{{ route('shop.show', $produk) }}"><x-foto :produk="$produk" class="pic" /></a>
    <div class="body">
        <div>
            <a href="{{ route('shop.show', $produk) }}"><b>{{ $produk->name }}</b></a>
            <span>{{ $produk->pedagang?->store_name ?? $produk->pedagang?->name }} · stok {{ $produk->stock }}</span>
            <strong class="num">Rp {{ number_format($produk->price, 0, ',', '.') }}</strong>
        </div>
        @if ($beli && auth()->user()?->isPembeli())
            <form action="{{ route('cart.add', $produk) }}" method="POST" class="form-beli">
                @csrf
                <button type="submit" class="plus" aria-label="Tambah {{ $produk->name }} ke keranjang">+</button>
            </form>
        @endif
    </div>
</div>
