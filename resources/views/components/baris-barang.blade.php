@props(['item'])
<div class="row">
    <x-foto :produk="$item->product" class="thumb" />
    <div class="t">
        <b>{{ $item->product_name }}</b>
        <span>{{ $item->quantity }} × Rp {{ number_format($item->price, 0, ',', '.') }}</span>
    </div>
    {{ $slot }}
    <b><x-rupiah :nilai="$item->subtotal" /></b>
</div>
