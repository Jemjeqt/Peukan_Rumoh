@extends('layouts.dashboard')

@section('title', 'Riwayat')
@section('page_title', 'Sudah kamu antar')
@section('page_subtitle', $orders->total() . ' pengiriman selesai')
@section('header_actions')
    <a href="{{ route('kurir.deliveries.index') }}" class="btn">Pengiriman aktif</a>
@endsection

@section('content')
    <div class="gap"></div>
    @forelse ($orders as $order)
        <div class="row">
            <x-foto :produk="$order->items->first()?->product" class="thumb" />
            <div class="t">
                <b>{{ $order->user->name ?? 'Pembeli' }}</b>
                <span>#{{ $order->id }}, {{ Str::limit($order->shipping_address, 60) }}</span>
                <span>Diambil {{ $order->picked_up_at?->translatedFormat('d M, H:i') ?? '-' }}, sampai {{ $order->delivered_at?->translatedFormat('d M Y, H:i') ?? '-' }}</span>
            </div>
            <b><x-rupiah :nilai="$order->shipping_cost" /></b>
        </div>
    @empty
        <x-kosong ikon="struk" judul="Belum ada riwayat">
            Pengiriman yang selesai tampil di sini.
        </x-kosong>
    @endforelse
    {{ $orders->links('partials.pagination') }}

    @if ($returns->isNotEmpty())
        <h2 class="h2">Return yang sudah kamu kerjakan</h2>
        @foreach ($returns as $return)
            <div class="row">
                <span class="avatar">{{ mb_strtoupper(mb_substr($return->order->user->name ?? 'P', 0, 2)) }}</span>
                <div class="t">
                    <b>{{ $return->order->user->name ?? 'Pembeli' }}</b>
                    <span>Return #{{ $return->id }}, {{ $return->type_label }}, diperbarui {{ $return->updated_at->translatedFormat('d M Y, H:i') }}</span>
                </div>
                <x-status :model="$return" />
            </div>
        @endforeach
    @endif
@endsection
