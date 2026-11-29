@extends('layouts.app')

@section('title', 'Profil')

@section('cover')
    <div class="page narrow head-row">
        <span class="avatar xl gold-bg">{{ mb_strtoupper(mb_substr($user->name, 0, 2)) }}</span>
        <div>
            <h1 class="h1">{{ $user->name }}</h1>
            <p>{{ $user->email }}, bergabung {{ $user->created_at->translatedFormat('M Y') }}</p>
        </div>
        @if (!empty($stats))
            <div class="facts light">
                <div><b>{{ $stats['total_orders'] ?? 0 }}</b>Total pesanan</div>
                <div><b><x-rupiah :nilai="$stats['total_spent'] ?? 0" /></b>Belanja selesai</div>
            </div>
        @endif
    </div>
@endsection

@section('content')
    <div class="page narrow">
        <div class="duo">
            <div>
                <h2 class="h2">Data diri</h2>
                <form action="{{ route('profile.update') }}" method="POST">
                    @csrf
                    <div class="row2">
                        <div class="field"><label for="name">Nama</label><input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
                        <div class="field"><label for="phone">Telepon</label><input class="input" id="phone" name="phone" value="{{ old('phone', $user->phone) }}"></div>
                    </div>
                    <div class="field"><label for="email">Email</label><input class="input" type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required></div>
                    <div class="field"><label for="address">Alamat</label><textarea class="input" id="address" name="address">{{ old('address', $user->address) }}</textarea></div>
                    <button type="submit" class="btn">Simpan perubahan</button>
                </form>

                <h2 class="h2">Pesanan terakhir</h2>
                @forelse ($orders as $order)
                    <div class="row">
                        <x-foto :produk="$order->items->first()?->product" class="thumb" />
                        <div class="t">
                            <b>#{{ $order->id }}, {{ $order->status_label }}</b>
                            <span>{{ $order->created_at->translatedFormat('d M Y') }}, <x-rupiah :nilai="$order->total" /></span>
                        </div>
                        <a href="{{ route('pembeli.orders.show', $order) }}" class="btn btn-ghost btn-sm">Lihat</a>
                    </div>
                @empty
                    <p class="sub">Belum ada pesanan.</p>
                @endforelse
                {{ $orders->links('partials.pagination') }}
            </div>
            <div class="bag">
                <h3>Ubah kata sandi</h3>
                <form action="{{ route('profile.password') }}" method="POST">
                    @csrf
                    <div class="field"><label for="current_password">Kata sandi sekarang</label><input class="input" type="password" id="current_password" name="current_password" autocomplete="current-password" required></div>
                    <div class="field"><label for="password">Kata sandi baru</label><input class="input" type="password" id="password" name="password" autocomplete="new-password" required></div>
                    <div class="field"><label for="password_confirmation">Ulangi kata sandi baru</label><input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required></div>
                    <button type="submit" class="btn w">Ubah kata sandi</button>
                </form>
            </div>
        </div>
    </div>
@endsection
