@php
    $pesanBaru = \App\Models\Message::where('receiver_id', auth()->id())->where('is_read', false)->count();
    $pesananBaru = \App\Models\Order::where('status', 'paid')->where('seller_id', auth()->id())->count();
    $returnMenunggu = \App\Models\ProductReturn::whereIn('status', ['pending', 'received'])->whereHas('order', fn ($query) => $query->where('seller_id', auth()->id()))->count();
    $menu = [
        ['Dashboard', 'pedagang.dashboard', 'pedagang.dashboard', 'kisi', 0],
        ['Produk', 'pedagang.products.index', 'pedagang.products.*', 'kotak', 0],
        ['Pesanan', 'pedagang.orders.index', 'pedagang.orders.*', 'struk', $pesananBaru],
        ['Return', 'pedagang.returns.index', 'pedagang.returns.*', 'balik', $returnMenunggu],
        ['Transaksi', 'pedagang.transactions.index', 'pedagang.transactions.*', 'dompet', 0],
        ['Ulasan', 'pedagang.reviews.index', 'pedagang.reviews.*', 'bintang', 0],
        ['Pesan', 'chat.index', 'chat.*', 'pesan', $pesanBaru],
        ['Notifikasi', 'notifications.index', 'notifications.*', 'lonceng', auth()->user()->unreadNotifications()->count()],
        ['Toko', 'profile.index', 'profile.*', 'orang', 0],
    ];
@endphp
@foreach ($menu as [$label, $rute, $pola, $ikon, $jumlah])
    <a href="{{ route($rute) }}" @class(['on' => request()->routeIs($pola)]) @if ($ikon === 'lonceng') id="menu-notifikasi" @endif>
        <x-ikon :nama="$ikon" />{{ $label }}
        @if ($jumlah)
            <span class="count">{{ $jumlah }}</span>
        @endif
    </a>
@endforeach
