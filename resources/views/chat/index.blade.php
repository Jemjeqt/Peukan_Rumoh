@extends(auth()->user()->isPembeli() ? 'layouts.app' : 'layouts.dashboard')

@section('title', 'Pesan')
@section('page_title', 'Pesan')

@section('content')
    @if (auth()->user()->isPembeli())
        <h1 class="h1">Pesan</h1>
    @endif
    <div class="gap"></div>
    @if ($conversations->isEmpty())
        <x-kosong ikon="pesan" judul="Belum ada percakapan">
            Mulai chat dari halaman produk atau detail pesanan.
        </x-kosong>
    @else
        <div class="talk">
            @include('chat.partials.daftar')
            <div class="room">
                <div class="empty"><b>Pilih percakapan</b><div class="sub">Pesanmu tampil di sini.</div></div>
            </div>
        </div>
    @endif
@endsection
