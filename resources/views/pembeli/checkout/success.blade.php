@extends('layouts.app')

@section('title', 'Pembayaran berhasil')

@section('content')
    <div class="page narrow">
        <x-tahapan :nama="['Keranjang', 'Alamat', 'Pembayaran', 'Selesai']" :ke="3" />
        <div class="duo">
            <div>
                <h1 class="h1">Pembayaran masuk.<br><em>Pesananmu diteruskan</em> ke pedagang.</h1>
                <p class="sub">Pesanan #{{ $order->id }}, <x-rupiah :nilai="$order->total" /></p>
                <div class="gap"></div>
                <x-riwayat :langkah="['Pesanan dibuat' => $order->created_at, 'Dibayar' => $order->paid_at, 'Kurir ditugaskan' => $order->kurir_assigned_at, 'Sampai' => $order->delivered_at]" />
                <div class="btns">
                    <a href="{{ route('pembeli.orders.show', $order) }}" class="btn">Lacak pesanan</a>
                    <a href="{{ route('shop.index') }}" class="btn btn-ghost">Belanja lagi</a>
                </div>
            </div>
            <div class="bag">
                <h3>Rincian</h3>
                @foreach ($order->items as $item)
                    <x-baris-barang :item="$item" />
                @endforeach
                <div class="gap"></div>
                <x-ringkasan :order="$order" />
                <div class="kv"><span>Alamat</span><b>{{ $order->shipping_address }}</b></div>
                <div class="kv"><span>Telepon</span><b>{{ $order->phone }}</b></div>
            </div>
        </div>
    </div>
@endsection
