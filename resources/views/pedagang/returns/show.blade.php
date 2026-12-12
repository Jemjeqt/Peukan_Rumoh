@extends('layouts.dashboard')

@section('title', 'Return #' . $return->id)
@section('page_title', 'Return ' . ($return->user->name ?? ''))
@section('page_subtitle', '#' . $return->id . ', pesanan #' . $return->order_id . ', ' . $return->type_label . ', ' . $return->status_label)
@section('header_actions')
    <a href="{{ route('pedagang.returns.index') }}" class="btn btn-ghost">Kembali ke daftar</a>
@endsection

@section('content')
    <x-tahapan-return :return="$return" />
    <div class="duo">
        <div>
            <div class="quote"><q>{{ $return->reason }}</q><span>Alasan pembeli</span></div>
            @if ($return->evidence)
                <div class="gap"></div>
                <img src="{{ $return->evidence_url }}" alt="Foto bukti return" class="photo">
            @endif
            <h2 class="h2">Barang dalam pesanan</h2>
            @foreach ($return->order->items as $item)
                <x-baris-barang :item="$item" />
            @endforeach
            <div class="gap"></div>
            <x-ringkasan :order="$return->order" />
        </div>
        <div>
            @if ($return->status === 'pending')
                <div class="bag">
                    <h3>Setujui atau tolak?</h3>
                    <form action="{{ route('pedagang.returns.approve', $return) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn w">Setujui return</button>
                    </form>
                    <div class="note">Kurir pengambil dipilih otomatis. Tanpa respons dalam {{ config('pemantauan.batas_respons_return_hari') }} hari, return disetujui otomatis.</div>
                    <div class="gap"></div>
                    <form action="{{ route('pedagang.returns.reject', $return) }}" method="POST">
                        @csrf
                        <div class="field">
                            <label for="rejection_notes">Alasan penolakan</label>
                            <textarea class="input" id="rejection_notes" name="rejection_notes" maxlength="500" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-danger w">Tolak return</button>
                    </form>
                </div>
            @elseif ($return->status === 'received' && $return->type === 'replacement')
                <div class="bag">
                    <h3>Barang sudah kembali</h3>
                    <p class="sub">Stok berkurang sejumlah barang pesanan. Kurir pengantar dipilih otomatis.</p>
                    @error('stock') <div class="flash bad">{{ $message }}</div> @enderror
                    <form action="{{ route('pedagang.returns.send-replacement', $return) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn w">Kirim barang pengganti</button>
                    </form>
                </div>
            @elseif ($return->status === 'received')
                <div class="bag">
                    <h3>Kirim uang kembali</h3>
                    <div class="big"><x-rupiah :nilai="$return->order->total" /></div>
                    <p class="sub">Sudah termasuk ongkos kirim <x-rupiah :nilai="$return->order->shipping_cost" />. Transfer ke pembeli, lalu unggah bukti.</p>
                    <form action="{{ route('pedagang.returns.send-refund', $return) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="field">
                            <label for="refund_proof">Bukti transfer (JPG atau PNG, maksimal 2 MB)</label>
                            <input type="file" class="input" id="refund_proof" name="refund_proof" accept="image/jpeg,image/png" required>
                        </div>
                        <button type="submit" class="btn w">Kirim bukti</button>
                    </form>
                </div>
            @endif

            @if ($return->rejection_notes)
                <div class="soft">
                    <h3>Catatan</h3>
                    <p>{{ $return->rejection_notes }}</p>
                </div>
            @endif
            @if ($return->refund_proof)
                <h2 class="h2">Bukti transfer</h2>
                <img src="{{ $return->refund_proof_url }}" alt="Bukti transfer" class="photo">
            @endif

            <h2 class="h2">Pembeli</h2>
            <div class="kv"><span>Nama</span><b>{{ $return->user->name ?? '-' }}</b></div>
            <div class="kv"><span>Email</span><b>{{ $return->user->email ?? '-' }}</b></div>
            <div class="kv"><span>Telepon</span><b>{{ $return->user->phone ?? '-' }}</b></div>
            <div class="kv"><span>Alamat</span><b>{{ $return->order->shipping_address ?? '-' }}</b></div>
            @if ($return->kurir)
                <div class="kv"><span>Kurir jemput</span><b>{{ $return->kurir->name }}</b></div>
            @endif
            @if ($return->replacementKurir)
                <div class="kv"><span>Kurir pengganti</span><b>{{ $return->replacementKurir->name }}</b></div>
            @endif

            <h2 class="h2">Riwayat</h2>
            <x-riwayat-return :return="$return" />
        </div>
    </div>
@endsection
