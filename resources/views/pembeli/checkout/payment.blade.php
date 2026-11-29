@extends('layouts.app')

@section('title', 'Pembayaran')

@section('content')
    <div class="page narrow">
        <x-tahapan :nama="['Keranjang', 'Alamat', 'Pembayaran', 'Selesai']" :ke="2" />
        <div class="duo">
            <div>
                <h1 class="h1">Selesaikan pembayaran</h1>
                <p class="sub">Pesanan #{{ $order->id }}, batas {{ $order->created_at->addHours(config('pemantauan.batas_bayar_jam'))->translatedFormat('d M Y, H:i') }}</p>
                <div class="big"><x-rupiah :nilai="$order->total" /></div>
                @if ($remaining > 1)
                    <div class="flash info">Belanja dipisah per toko. Masih ada {{ $remaining }} pesanan yang perlu dibayar, satu per satu.</div>
                @endif
                <div class="note">Pembayaran masih simulasi, belum terhubung ke payment gateway. Jika gagal, pesanan dibatalkan dan stok dikembalikan.</div>
                <div class="btns">
                    <a href="{{ route('checkout.demo-pay', [$order, 'success']) }}" class="btn">Simulasikan berhasil</a>
                    <a href="{{ route('checkout.demo-pay', [$order, 'failed']) }}" class="btn btn-danger" onclick="return confirm('Pesanan akan dibatalkan. Lanjutkan?')">Simulasikan gagal</a>
                </div>
            </div>
            <div class="bag">
                <h3>Rincian</h3>
                @foreach ($order->items as $item)
                    <x-baris-barang :item="$item" />
                @endforeach
                <div class="gap"></div>
                <x-ringkasan :order="$order" />
            </div>
        </div>
    </div>
@endsection
