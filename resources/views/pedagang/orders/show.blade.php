@extends('layouts.dashboard')

@section('title', 'Pesanan #' . $order->id)
@section('page_title', 'Pesanan ' . ($order->user->name ?? ''))
@section('page_subtitle', '#' . $order->id . ', ' . $order->created_at->translatedFormat('d M Y, H:i') . ', ' . $order->status_label)
@section('header_actions')
    <a href="{{ route('pedagang.orders.index') }}" class="btn btn-ghost">Kembali ke daftar</a>
@endsection

@section('content')
    @if ($order->cancel_reason)
        <div class="gap"></div>
        <div class="flash warn">Dibatalkan otomatis: {{ $order->cancel_reason }}</div>
    @endif
    <x-tahapan-pesanan :status="$order->status" />

    <div class="duo">
        <div>
            @foreach ($order->items as $item)
                <x-baris-barang :item="$item" />
            @endforeach
            <div class="gap"></div>
            <x-ringkasan :order="$order" />

            <h2 class="h2">Dikirim ke</h2>
            <div class="kv"><span>Penerima</span><b>{{ $order->user->name ?? '-' }}</b></div>
            <div class="kv"><span>Telepon</span><b>{{ $order->phone ?? '-' }}</b></div>
            <div class="kv"><span>Alamat</span><b>{{ $order->shipping_address ?? '-' }}</b></div>
            @if ($order->notes)
                <div class="kv"><span>Catatan</span><b>{{ $order->notes }}</b></div>
            @endif
            <div class="kv"><span>Metode bayar</span><b>{{ ucfirst($order->payment_method ?? '-') }}</b></div>
        </div>
        <div>
            @if (in_array($order->status, ['paid', 'processing']))
                <div class="bag">
                    <h3>{{ $order->status === 'paid' ? 'Pesanan sudah dibayar' : 'Barang sudah siap?' }}</h3>
                    @if ($order->status === 'paid')
                        <form action="{{ route('pedagang.orders.process', $order) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn w">Mulai proses pesanan</button>
                        </form>
                    @endif
                    <form action="{{ route('pedagang.orders.ready-pickup', $order) }}" method="POST">
                        @csrf
                        <button type="submit" @class(['btn', 'w', 'btn-ghost' => $order->status === 'paid'])>Siap diambil kurir</button>
                    </form>
                    <div class="note">
                        Kurir dengan tugas paling sedikit dipilih otomatis.
                        @if ($order->status === 'paid' && $order->paid_at)
                            Proses sebelum {{ $order->paid_at->addHours(config('pemantauan.batas_proses_jam'))->translatedFormat('d M Y, H:i') }}, lewat batas pesanan dibatalkan.
                        @elseif ($order->status === 'processing' && $order->processed_at)
                            Tandai siap sebelum {{ $order->processed_at->addHours(config('pemantauan.batas_siap_jam'))->translatedFormat('d M Y, H:i') }}, lewat batas pesanan dibatalkan.
                        @endif
                    </div>
                </div>
            @endif
            @if ($order->user)
                <div class="seller">
                    <span class="avatar">{{ mb_strtoupper(mb_substr($order->user->name, 0, 2)) }}</span>
                    <div><b>{{ $order->user->name }}</b><span>Pembeli</span></div>
                    <a href="{{ route('chat.show', ['user' => $order->user->id, 'order_id' => $order->id]) }}" class="btn btn-ghost btn-sm">Chat</a>
                </div>
            @endif
            @if ($order->kurir)
                <div class="seller">
                    <span class="avatar">{{ mb_strtoupper(mb_substr($order->kurir->name, 0, 2)) }}</span>
                    <div><b>{{ $order->kurir->name }}</b><span>Kurir, {{ $order->kurir->phone }}</span></div>
                    <a href="{{ route('chat.show', $order->kurir) }}" class="btn btn-ghost btn-sm">Chat</a>
                </div>
            @endif
            <h2 class="h2">Riwayat</h2>
            <x-riwayat :langkah="['Pesanan dibuat' => $order->created_at, 'Dibayar' => $order->paid_at, 'Mulai diproses' => $order->processed_at, 'Kurir ditugaskan' => $order->kurir_assigned_at, 'Diambil kurir' => $order->picked_up_at, 'Sampai' => $order->delivered_at]" />
        </div>
    </div>
@endsection
