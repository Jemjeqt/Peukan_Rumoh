@extends('layouts.dashboard')

@section('title', 'Return')
@section('page_title', 'Return')
@section('page_subtitle', $returns->total() . ' tugas')

@section('content')
    <form method="GET" class="filters">
        <select name="status" class="input" aria-label="Status" onchange="this.form.submit()">
            <option value="">Return aktif</option>
            <option value="pickup" @selected(request('status') === 'pickup')>Siap diambil</option>
            <option value="received" @selected(request('status') === 'received')>Sudah diterima pedagang</option>
        </select>
        <noscript><button type="submit" class="btn btn-sm">Terapkan</button></noscript>
    </form>
    <div class="gap"></div>
    @forelse ($returns as $return)
        <div class="row">
            <span class="avatar">{{ mb_strtoupper(mb_substr($return->user->name ?? 'P', 0, 2)) }}</span>
            <div class="t">
                <b>{{ $return->user->name ?? '-' }}</b>
                <span>Return #{{ $return->id }}, {{ $return->type_label }}, {{ Str::limit($return->order->shipping_address ?? '-', 50) }}</span>
            </div>
            <x-status :model="$return" />
            @if ($return->status === 'pickup')
                <form action="{{ route('kurir.returns.pickup', $return) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="btn btn-sm">Ambil</button>
                </form>
            @elseif ($return->status === 'delivering')
                <form action="{{ route('kurir.returns.deliver', $return) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="btn btn-sm">Sampai di pedagang</button>
                </form>
            @elseif ($return->status === 'replacement_shipping')
                <form action="{{ route('kurir.returns.deliver-replacement', $return) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="btn btn-sm">Sampai di pembeli</button>
                </form>
            @endif
            <a href="{{ route('kurir.returns.show', $return) }}" class="btn btn-ghost btn-sm">Detail</a>
        </div>
    @empty
        <x-kosong ikon="balik" judul="Tidak ada tugas return">
            Tugas return diberikan otomatis ke akunmu.
        </x-kosong>
    @endforelse
    {{ $returns->withQueryString()->links('partials.pagination') }}
@endsection
