@php
    $pesanBaru = \App\Models\Message::where('receiver_id', auth()->id())->where('is_read', false)->count();
    $menu = [
        ['Beranda', 'kurir.dashboard', 'kurir.dashboard', 'kisi', 0],
        ['Tugas', 'kurir.deliveries.index', ['kurir.deliveries.index', 'kurir.deliveries.show'], 'truk', 0],
        ['Return', 'kurir.returns.index', 'kurir.returns.*', 'balik', 0],
        ['Riwayat', 'kurir.deliveries.history', 'kurir.deliveries.history', 'struk', 0],
        ['Pesan', 'chat.index', 'chat.*', 'pesan', $pesanBaru],
        ['Notifikasi', 'notifications.index', 'notifications.*', 'lonceng', auth()->user()->unreadNotifications()->count()],
        ['Profil', 'profile.index', 'profile.*', 'orang', 0],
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
