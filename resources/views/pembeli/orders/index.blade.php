@extends('layouts.app')

@section('title', 'Pesanan')

@section('content')
    @if ($orders->isEmpty())
        <x-kosong ikon="struk" judul="Belum ada pesanan">
            Pesanan yang kamu buat tampil di sini.
            <x-slot:aksi><a href="{{ route('shop.index') }}" class="btn">Mulai belanja</a></x-slot:aksi>
        </x-kosong>
    @else
        <div class="page narrow">
            <h1 class="h1">Pesananmu</h1>
            <p class="sub">Terbaru di atas.</p>
            <div class="gap"></div>
            @foreach ($orders as $order)
                @php($return = $returns[$order->id] ?? null)
                <div @class(['row', 'on' => in_array($order->status, ['pending', 'delivered'])])>
                    <div class="thumbs">
                        @foreach ($order->items->take(2) as $item)
                            <x-foto :produk="$item->product" />
                        @endforeach
                    </div>
                    <div class="t">
                        <b>{{ $return && !in_array($return->status, ['completed', 'rejected']) ? 'Return: ' . $return->status_label : $order->status_label }}</b>
                        <span>#{{ $order->id }}, {{ $order->created_at->translatedFormat('d M Y') }},
                            {{ Str::limit($order->items->pluck('product_name')->join(', '), 60) }},
                            <x-rupiah :nilai="$order->total" /></span>
                        @if ($order->status === 'cancelled')
                            <span>{{ $order->cancel_reason }}</span>
                        @else
                            <x-tahapan-pesanan :status="$order->status" ringkas />
                        @endif
                    </div>
                    @if ($order->status === 'pending')
                        <a href="{{ route('checkout.pay-order', $order) }}" class="btn btn-sm">Bayar</a>
                    @elseif ($order->status === 'delivered')
                        <form action="{{ route('pembeli.orders.confirm-delivery', $order) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="btn btn-sm">Konfirmasi diterima</button>
                        </form>
                    @endif
                    <a href="{{ route('pembeli.orders.show', $order) }}" class="btn btn-ghost btn-sm">Lihat detail</a>
                </div>
            @endforeach
            {{ $orders->links('partials.pagination') }}
        </div>
    @endif
@endsection
