@extends('layouts.dashboard')

@section('title', 'Dashboard')
@section('page_title', 'Halo, ' . (auth()->user()->store_name ?? auth()->user()->name))
@section('page_subtitle')
    {{ $tugas->count() + $returnTugas->count() > 0 ? ($tugas->count() + $returnTugas->count()) . ' hal menunggumu.' : 'Nggak ada yang menunggu. Santai dulu.' }}
@endsection
@section('header_actions')
    <div class="btns">
        <a href="{{ route('pedagang.report.export') }}" class="btn btn-ghost" download="laporan_penjualan_{{ now()->format('Y-m') }}.pdf">Unduh laporan PDF</a>
        <a href="{{ route('pedagang.products.create') }}" class="btn">Tambah produk</a>
    </div>
@endsection

@section('content')
    <div class="duo">
        <div>
            @foreach ($tugas as $order)
                <div class="row">
                    <x-foto :produk="$order->items->first()?->product" class="thumb" />
                    <div class="t">
                        <b>{{ $order->status === 'paid' ? 'Pesanan baru dari ' : 'Siapkan pesanan ' }}{{ $order->user->name ?? '-' }}</b>
                        <span>#{{ $order->id }}, <x-rupiah :nilai="$order->total" /></span>
                    </div>
                    <a href="{{ route('pedagang.orders.show', $order) }}" class="btn btn-sm">{{ $order->status === 'paid' ? 'Proses' : 'Tandai siap' }}</a>
                </div>
            @endforeach
            @foreach ($returnTugas as $return)
                <div class="row">
                    <x-foto :produk="$return->order->items->first()?->product" class="thumb" />
                    <div class="t">
                        <b>Return dari {{ $return->user->name ?? '-' }}</b>
                        <span>#{{ $return->id }}, {{ $return->status_label }}</span>
                    </div>
                    <a href="{{ route('pedagang.returns.show', $return) }}" class="btn btn-ghost btn-sm">Tinjau</a>
                </div>
            @endforeach

            <h2 class="h2">7 hari terakhir</h2>
            <x-gelombang :harian="$dailyRevenue" />

            <h2 class="h2">6 bulan terakhir</h2>
            @php($puncakBulan = max(1, collect($monthlyRevenue)->max('amount')))
            @foreach ($monthlyRevenue as $bulan)
                <div class="dist wide">
                    <span>{{ $bulan['month'] }}</span>
                    <div class="bar"><i style="width: {{ round($bulan['amount'] / $puncakBulan * 100) }}%"></i></div>
                    <x-rupiah :nilai="$bulan['amount']" />
                </div>
            @endforeach
        </div>

        <div>
            <div class="money">
                <span class="sub">Pendapatan bulan ini</span>
                <div class="big"><x-rupiah :nilai="$revenue['this_month']" /></div>
                @foreach (['today' => 'Hari ini', 'this_week' => 'Minggu ini', 'this_year' => 'Tahun ini', 'total' => 'Total'] as $kunci => $label)
                    <div class="kv"><span>{{ $label }}</span><b><x-rupiah :nilai="$revenue[$kunci]" /></b></div>
                @endforeach
            </div>
            <div class="facts">
                <div><b>{{ $stats['total_orders'] }}</b>pesanan</div>
                <div><b>{{ $stats['pending_orders'] }}</b>pesanan aktif</div>
                <div><b>{{ $stats['active_products'] }}/{{ $stats['total_products'] }}</b>produk aktif</div>
                <div><b>{{ $stats['out_of_stock'] }}</b>stok habis</div>
            </div>
        </div>
    </div>

    @if ($lowStockProducts->isNotEmpty())
        <h2 class="h2">Stok menipis</h2>
        <div class="circles">
            @foreach ($lowStockProducts as $product)
                <figure>
                    <a href="{{ route('pedagang.products.edit', $product) }}"><x-foto :produk="$product" class="thumb" /></a>
                    <b>{{ $product->name }}</b>
                    <span class="low">sisa {{ $product->stock }}</span>
                </figure>
            @endforeach
        </div>
    @endif

    <h2 class="h2">Pesanan terbaru</h2>
    @forelse ($recentOrders as $order)
        <a href="{{ route('pedagang.orders.show', $order) }}" class="row">
            <div class="t"><b>#{{ $order->id }}, {{ $order->user->name ?? '-' }}</b><span>{{ $order->created_at->diffForHumans() }}</span></div>
            <x-status :model="$order" />
            <b><x-rupiah :nilai="$order->total" /></b>
        </a>
    @empty
        <p class="sub">Belum ada pesanan.</p>
    @endforelse

    <h2 class="h2">Produk terlaris</h2>
    @forelse ($topProducts as $item)
        <div class="row">
            <x-foto :produk="$item->product" class="thumb" />
            <div class="t"><b>{{ $item->product->name ?? '-' }}</b><span>{{ $item->total_sold }} terjual</span></div>
            <b><x-rupiah :nilai="$item->total_revenue" /></b>
        </div>
    @empty
        <p class="sub">Belum ada penjualan.</p>
    @endforelse
@endsection
