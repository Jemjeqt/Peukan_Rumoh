@extends('layouts.dashboard')

@section('title', 'Return')
@section('page_title', 'Pengembalian')
@section('page_subtitle', 'Permintaan return dari pembeli.')

@section('content')
    <form method="GET" class="filters">
        <select name="status" class="input" aria-label="Status" onchange="this.form.submit()">
            <option value="">Semua status</option>
            @foreach (['pending' => 'Menunggu', 'pickup' => 'Siap Diambil', 'delivering' => 'Diantar ke Pedagang', 'received' => 'Diterima', 'replacement_shipping' => 'Pengganti Dikirim', 'replacement_delivered' => 'Pengganti Sampai', 'refund_sent' => 'Uang Dikirim', 'completed' => 'Selesai', 'rejected' => 'Ditolak'] as $nilai => $label)
                <option value="{{ $nilai }}" @selected(request('status') === $nilai)>{{ $label }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="btn btn-sm">Terapkan</button></noscript>
    </form>
    <div class="gap"></div>
    @forelse ($returns as $return)
        <div @class(['row', 'on' => $return->status === 'pending'])>
            <span class="avatar">{{ mb_strtoupper(mb_substr($return->user->name ?? 'P', 0, 2)) }}</span>
            <div class="t">
                <b>{{ $return->user->name ?? '-' }}</b>
                <span>Return #{{ $return->id }}, pesanan #{{ $return->order_id }}, {{ $return->type_label }}, {{ $return->created_at->translatedFormat('d M Y') }}</span>
            </div>
            <x-status :model="$return" />
            <a href="{{ route('pedagang.returns.show', $return) }}" class="btn btn-ghost btn-sm">Detail</a>
        </div>
    @empty
        <x-kosong ikon="balik" judul="Belum ada return">
            Permintaan return dari pembeli tampil di sini.
        </x-kosong>
    @endforelse
    {{ $returns->withQueryString()->links('partials.pagination') }}
@endsection
