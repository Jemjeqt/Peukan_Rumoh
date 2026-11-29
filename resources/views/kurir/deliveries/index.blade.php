@extends('layouts.dashboard')

@section('title', 'Pengiriman')
@section('page_title', 'Pengiriman')
@section('page_subtitle', $orders->total() . ' tugas')
@section('header_actions')
    <a href="{{ route('kurir.deliveries.history') }}" class="btn btn-ghost">Riwayat</a>
@endsection

@section('content')
    <form method="GET" class="filters">
        <select name="status" class="input" aria-label="Status" onchange="this.form.submit()">
            <option value="">Pengiriman aktif</option>
            <option value="ready_pickup" @selected(request('status') === 'ready_pickup')>Siap diambil</option>
            <option value="shipped" @selected(request('status') === 'shipped')>Dalam pengiriman</option>
        </select>
        <noscript><button type="submit" class="btn btn-sm">Terapkan</button></noscript>
    </form>
    <div class="gap"></div>
    @forelse ($orders as $order)
        <x-tugas-kirim :order="$order" />
    @empty
        <x-kosong ikon="truk" judul="Belum ada tugas">
            Pesanan siap diambil diberikan otomatis ke akunmu.
            <x-slot:aksi><a href="{{ route('kurir.deliveries.history') }}" class="btn btn-ghost">Lihat riwayat</a></x-slot:aksi>
        </x-kosong>
    @endforelse
    {{ $orders->withQueryString()->links('partials.pagination') }}
@endsection
