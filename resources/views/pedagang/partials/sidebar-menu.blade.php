@php
    $pesanBaru = \App\Models\Message::where('receiver_id', auth()->id())->where('is_read', false)->count();
    $milikToko = fn ($query) => $query->where('user_id', auth()->id());
    $pesananBaru = \App\Models\Order::where('status', 'paid')->whereHas('items.product', $milikToko)->count();
    $returnMenunggu = \App\Models\ProductReturn::whereIn('status', ['pending', 'received'])->whereHas('order.items.product', $milikToko)->count();
    $menu = [
        ['Dashboard', 'pedagang.dashboard', 'pedagang.dashboard', 'kisi', 0],
        ['Produk', 'pedagang.products.index', 'pedagang.products.*', 'kotak', 0],
        ['Pesanan', 'pedagang.orders.index', 'pedagang.orders.*', 'struk', $pesananBaru],
        ['Return', 'pedagang.returns.index', 'pedagang.returns.*', 'balik', $returnMenunggu],
        ['Ulasan', 'pedagang.reviews.index', 'pedagang.reviews.*', 'bintang', 0],
        ['Pesan', 'chat.index', 'chat.*', 'pesan', $pesanBaru],
        ['Toko', 'profile.index', 'profile.*', 'orang', 0],
    ];
@endphp
@foreach ($menu as [$label, $rute, $pola, $ikon, $jumlah])
    <a href="{{ route($rute) }}" @class(['on' => request()->routeIs($pola)])>
        <x-ikon :nama="$ikon" />{{ $label }}
        @if ($jumlah)
            <span class="count">{{ $jumlah }}</span>
        @endif
    </a>
@endforeach
