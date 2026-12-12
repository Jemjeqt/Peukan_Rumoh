@extends('layouts.dashboard')

@section('title', 'Transaksi')
@section('page_title', 'Riwayat transaksi')
@section('page_subtitle', 'Penjualan yang sudah dibayar. Nominal tanpa ongkos kirim.')

@section('content')
    <form method="GET" class="filters">
        <input type="month" name="bulan" class="input" aria-label="Bulan" value="{{ request('bulan') }}">
        <button type="submit" class="btn btn-sm">Terapkan</button>
        @if (request('bulan'))
            <a href="{{ route('pedagang.transactions.index') }}">Semua waktu</a>
        @endif
    </form>
    @error('bulan') <div class="hint err">{{ $message }}</div> @enderror

    <div class="facts">
        <div><b>{{ $jumlah }}</b>transaksi</div>
        <div><b><x-rupiah :nilai="$total" /></b>pendapatan</div>
    </div>

    @forelse ($orders as $order)
        @php($dikembalikan = $order->productReturn?->type === 'refund' && $order->productReturn->status === 'completed')
        <a href="{{ route('pedagang.orders.show', $order) }}" class="row">
            <x-foto :produk="$order->items->first()?->product" class="thumb" />
            <div class="t">
                <b>{{ $order->user->name ?? '-' }}</b>
                <span>#{{ $order->id }}, dibayar {{ $order->paid_at->translatedFormat('d M Y, H:i') }},
                    {{ Str::limit($order->items->map(fn ($item) => $item->product_name . ' x' . $item->quantity)->join(', '), 60) }}</span>
            </div>
            @if ($dikembalikan)
                <span class="chip bad">Dana dikembalikan</span>
                <s><x-rupiah :nilai="$order->items->sum('subtotal')" /></s>
            @else
                <x-status :model="$order" />
                <b><x-rupiah :nilai="$order->items->sum('subtotal')" /></b>
            @endif
        </a>
    @empty
        <x-kosong ikon="dompet" judul="Belum ada transaksi">
            Penjualan yang sudah dibayar tampil di sini.
        </x-kosong>
    @endforelse
    {{ $orders->withQueryString()->links('partials.pagination') }}
@endsection
