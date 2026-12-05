@extends('layouts.dashboard')

@section('title', 'Pesanan')
@section('page_title', 'Pesanan masuk')
@section('page_subtitle', 'Pesanan yang memuat produk tokomu.')

@section('content')
    <form method="GET" class="filters">
        <select name="status" class="input" aria-label="Status" onchange="this.form.submit()">
            <option value="">Semua status</option>
            @foreach (['paid' => 'Sudah Dibayar', 'processing' => 'Diproses', 'ready_pickup' => 'Siap Diambil', 'shipped' => 'Dalam Pengiriman', 'delivered' => 'Menunggu Konfirmasi', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $nilai => $label)
                <option value="{{ $nilai }}" @selected(request('status') === $nilai)>{{ $label }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="btn btn-sm">Terapkan</button></noscript>
    </form>

    @if ($orders->isEmpty())
        <x-kosong ikon="struk" judul="Belum ada pesanan">
            Pesanan yang memuat produkmu tampil di sini.
        </x-kosong>
    @else
        <div class="gap"></div>
        @include('pedagang.orders.partials.table', ['orders' => $orders])
        {{ $orders->withQueryString()->links('partials.pagination') }}
    @endif
@endsection
