@extends('layouts.dashboard')

@section('title', 'Beranda')
@section('page_title', 'Halo, ' . auth()->user()->name)
@section('page_subtitle')
    @php($aktif = $stats['pending_pickup'] + $stats['in_delivery'] + $stats['returns'])
    {{ $aktif ? $aktif . ' tugas sedang jalan.' : 'Belum ada tugas. Tugas diberikan otomatis.' }}
@endsection

@section('content')
    <div class="duo">
        <div>
            @if ($pendingPickups->isEmpty() && $inDelivery->isEmpty())
                <x-kosong ikon="truk" judul="Belum ada pengiriman">
                    Pesanan siap diambil diberikan otomatis ke akunmu.
                </x-kosong>
            @endif
            @if ($pendingPickups->isNotEmpty())
                <h2 class="h2">Menunggu diambil</h2>
                @foreach ($pendingPickups as $order)
                    <x-tugas-kirim :order="$order" />
                @endforeach
            @endif
            @if ($inDelivery->isNotEmpty())
                <h2 class="h2">Sedang diantar</h2>
                @foreach ($inDelivery as $order)
                    <x-tugas-kirim :order="$order" />
                @endforeach
            @endif
            @if ($stats['returns'])
                <div class="btns"><a href="{{ route('kurir.returns.index') }}" class="btn btn-ghost">Lihat {{ $stats['returns'] }} tugas return</a></div>
            @endif
        </div>
        <div class="money">
            <span class="sub">Pendapatan ongkir hari ini</span>
            <div class="big"><x-rupiah :nilai="$stats['earnings_today']" /></div>
            <div class="kv"><span>Selesai hari ini</span><b>{{ $stats['completed_today'] }}</b></div>
            <div class="kv"><span>Total pengiriman</span><b>{{ $stats['total_completed'] }}</b></div>
            <div class="kv"><span>Total pendapatan</span><b><x-rupiah :nilai="$stats['total_earnings']" /></b></div>
        </div>
    </div>
@endsection
