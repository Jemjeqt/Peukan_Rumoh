@foreach ($orders as $order)
    <div @class(['row', 'on' => $order->status === 'paid'])>
        <x-foto :produk="$order->items->first()?->product" class="thumb" />
        <div class="t">
            <b>{{ $order->user->name ?? '-' }}</b>
            <span>#{{ $order->id }}, {{ $order->created_at->translatedFormat('d M Y, H:i') }},
                {{ Str::limit($order->items->map(fn ($item) => $item->product_name . ' x' . $item->quantity)->join(', '), 60) }}</span>
        </div>
        <x-status :model="$order" />
        <b><x-rupiah :nilai="$order->total" /></b>
        <a href="{{ route('pedagang.orders.show', $order) }}" class="btn btn-ghost btn-sm">Detail</a>
    </div>
@endforeach
