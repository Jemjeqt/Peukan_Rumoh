@extends('layouts.dashboard')

@php
    $toko = $return->order->items->first()?->product?->user;
    $pengganti = in_array($return->status, ['replacement_shipping', 'replacement_delivered']) && $isReplacementKurir;
    $titikToko = ['nama' => $toko?->store_name ?? $toko?->name ?? 'Toko', 'alamat' => $toko?->address, 'telepon' => $toko?->phone, 'orang' => $toko];
    $titikPembeli = ['nama' => $return->user->name ?? '-', 'alamat' => $return->order->shipping_address, 'telepon' => $return->user->phone, 'orang' => $return->user];
@endphp

@section('title', 'Return #' . $return->id)
@section('page_title', 'Return #' . $return->id)
@section('page_subtitle', $return->type_label . ', ' . $return->status_label)
@section('header_actions')
    <a href="{{ route('kurir.returns.index') }}" class="btn btn-ghost">Kembali ke return</a>
@endsection

@section('content')
    <x-tahapan-return :return="$return" />
    <div class="duo">
        <div>
            @if ($pengganti)
                <x-rute :dari="['label' => 'Ambil pengganti dari'] + $titikToko" :ke="['label' => 'Antar ke'] + $titikPembeli" />
            @else
                <x-rute :dari="['label' => 'Jemput dari'] + $titikPembeli" :ke="['label' => 'Antar ke'] + $titikToko" />
            @endif
        </div>
        <div class="bag">
            <h3>Yang dibawa</h3>
            <div class="quote"><q>{{ $return->reason }}</q><span>Alasan pembeli</span></div>
            @if ($return->evidence)
                <div class="gap"></div>
                <img src="{{ $return->evidence_url }}" alt="Foto bukti return" class="photo">
            @endif
            <div class="gap"></div>
            @foreach ($return->order->items as $item)
                <x-baris-barang :item="$item" />
            @endforeach

            @if ($return->status === 'pickup' && $isPickupKurir)
                <form action="{{ route('kurir.returns.pickup', $return) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn w">Ambil barang dari pembeli</button>
                </form>
                <div class="note">Periksa barang sesuai foto bukti sebelum dibawa.</div>
            @elseif ($return->status === 'delivering' && $isPickupKurir)
                <form action="{{ route('kurir.returns.deliver', $return) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn w">Sudah diantar ke pedagang</button>
                </form>
            @elseif ($return->status === 'replacement_shipping' && $isReplacementKurir)
                <form action="{{ route('kurir.returns.deliver-replacement', $return) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn w">Barang pengganti sudah diantar</button>
                </form>
                <div class="note">Pembeli mengonfirmasi setelah menerima.</div>
            @endif
        </div>
    </div>
@endsection
