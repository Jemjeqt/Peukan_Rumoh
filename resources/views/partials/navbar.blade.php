@php
    $pengguna = auth()->user();
    if ($pengguna?->isPembeli()) {
        $jumlahKeranjang = \App\Models\Cart::where('user_id', $pengguna->id)->count();
        $jumlahPesanan = \App\Models\Order::where('user_id', $pengguna->id)->whereNotIn('status', ['completed', 'cancelled'])->count()
            + \App\Models\ProductReturn::where('user_id', $pengguna->id)->whereIn('status', ['replacement_delivered', 'refund_sent'])->count();
        $pesanBaru = \App\Models\Message::where('receiver_id', $pengguna->id)->where('is_read', false)->count();
        $menu = [
            ['Beranda', 'home', 'home', null, null],
            ['Belanja', 'shop.index', 'shop.*', null, null],
            ['Keranjang', 'cart.index', 'cart.*', $jumlahKeranjang, 'cart-badge'],
            ['Pesanan', 'pembeli.orders.index', 'pembeli.orders.*', $jumlahPesanan, 'order-badge'],
            ['Pesan', 'chat.index', 'chat.*', $pesanBaru, 'chat-badge'],
        ];
    }
@endphp
<nav class="nav" aria-label="Menu utama">
    <x-brand />
    @auth
        <div class="links">
            @if ($pengguna->isPembeli())
                @foreach ($menu as [$label, $rute, $pola, $jumlah, $id])
                    <a href="{{ route($rute) }}" @class(['nav-link', 'on' => request()->routeIs($pola)])>
                        {{ $label }}
                        @if ($id)
                            <span class="count" id="{{ $id }}" @style(['display:none' => !$jumlah])>{{ $jumlah }}</span>
                        @endif
                    </a>
                @endforeach
            @else
                <a href="{{ route($pengguna->isPedagang() ? 'pedagang.dashboard' : 'kurir.dashboard') }}" class="nav-link">Panel {{ $pengguna->role }}</a>
            @endif
        </div>
        <div class="nav-end">
            <a href="{{ route('profile.index') }}" class="avatar" title="Profil {{ $pengguna->name }}" aria-label="Profil">
                {{ mb_strtoupper(mb_substr($pengguna->name, 0, 2)) }}
            </a>
            <form action="{{ route('logout') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="btn btn-ghost btn-sm">Keluar</button>
            </form>
        </div>
    @else
        <div class="nav-end">
            @if (\App\Http\Controllers\UnduhAplikasiController::tersedia())
                <a href="{{ route('welcome') }}#aplikasi" class="nav-link"><x-ikon nama="unduh" /> Aplikasi</a>
            @endif
            <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Masuk</a>
            <a href="{{ route('register') }}" class="btn btn-sm">Daftar</a>
        </div>
    @endauth
</nav>
