@extends('layouts.dashboard')

@php
    $toko = $order->items->first()?->product?->user;
    $ke = ['ready_pickup' => 0, 'shipped' => 1, 'delivered' => 2, 'completed' => 4][$order->status] ?? null;
@endphp

@section('title', 'Pengiriman #' . $order->id)
@section('page_title', 'Pengiriman #' . $order->id)
@section('page_subtitle', $order->status_label)
@section('header_actions')
    <a href="{{ route('kurir.deliveries.index') }}" class="btn btn-ghost">Kembali ke pengiriman</a>
@endsection

@section('content')
    @if ($ke !== null)
        <x-tahapan :nama="['Ambil', 'Antar', 'Konfirmasi pembeli', 'Selesai']" :ke="$ke" />
    @endif
    <div class="duo">
        <div>
            <x-rute
                :dari="['label' => 'Ambil dari', 'nama' => $toko?->store_name ?? $toko?->name ?? 'Toko', 'alamat' => $toko?->address, 'telepon' => $toko?->phone, 'orang' => $toko]"
                :ke="['label' => 'Antar ke', 'nama' => $order->user->name ?? '-', 'alamat' => $order->shipping_address, 'telepon' => $order->phone, 'orang' => $order->user]" />
        </div>
        <div class="bag">
            <h3>Isi pesanan</h3>
            @foreach ($order->items as $item)
                <x-baris-barang :item="$item" />
            @endforeach
            <div class="gap"></div>
            @if ($order->notes)
                <div class="kv"><span>Catatan</span><b>{{ $order->notes }}</b></div>
            @endif
            <div class="kv"><span>Ongkos kirim untukmu</span><b><x-rupiah :nilai="$order->shipping_cost" /></b></div>

            @if ($order->status === 'ready_pickup')
                <form action="{{ route('kurir.deliveries.pickup', $order) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn w">Ambil pesanan ini</button>
                </form>
                @if ($order->kurir_assigned_at)
                    <div class="note">Ambil sebelum {{ $order->kurir_assigned_at->addHours(config('pemantauan.batas_ambil_jam'))->translatedFormat('d M Y, H:i') }}. Lewat batas, tugas dialihkan.</div>
                @endif
            @elseif ($order->status === 'shipped')
                <form action="{{ route('kurir.deliveries.deliver', $order) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn w">Pesanan sudah diantar</button>
                </form>
                <div class="note">Diambil {{ $order->picked_up_at?->translatedFormat('d M Y, H:i') ?? '-' }}. Tekan setelah menyerahkan ke pembeli.</div>
            @elseif (in_array($order->status, ['delivered', 'completed']))
                <div class="note">Diantar {{ $order->delivered_at?->translatedFormat('d M Y, H:i') ?? '-' }}.{{ $order->status === 'delivered' ? ' Menunggu konfirmasi pembeli.' : '' }}</div>
            @endif
        </div>
    </div>
@endsection
