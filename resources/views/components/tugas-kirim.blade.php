@props(['order'])
<div class="row">
    <x-foto :produk="$order->items->first()?->product" class="thumb" />
    <div class="t">
        <b>{{ $order->status === 'ready_pickup' ? 'Ambil pesanan untuk ' : 'Antar ke ' }}{{ $order->user->name ?? '-' }}</b>
        <span>#{{ $order->id }}, {{ Str::limit($order->shipping_address, 60) }}</span>
    </div>
    <x-status :model="$order" />
    @if ($order->status === 'ready_pickup')
        <form action="{{ route('kurir.deliveries.pickup', $order) }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="btn btn-sm">Ambil</button>
        </form>
    @elseif ($order->status === 'shipped')
        <form action="{{ route('kurir.deliveries.deliver', $order) }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="btn btn-sm">Sudah diantar</button>
        </form>
    @endif
    <a href="{{ route('kurir.deliveries.show', $order) }}" class="btn btn-ghost btn-sm">Detail</a>
</div>
