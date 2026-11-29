@extends('layouts.app')

@section('title', 'Ajukan return')

@section('content')
    <div class="page narrow">
        <div class="sub"><a href="{{ route('pembeli.orders.show', $order) }}">Pesanan #{{ $order->id }}</a> / Return</div>
        <div class="duo">
            <form action="{{ route('pembeli.orders.return.store', $order) }}" method="POST" enctype="multipart/form-data" onsubmit="this.querySelector('[type=submit]').disabled = true">
                @csrf
                <h1 class="h1">Ada yang <em>nggak sesuai</em>?</h1>
                <p class="sub">Return berlaku untuk seluruh pesanan, satu kali per pesanan.</p>
                <div class="gap"></div>
                <fieldset class="pick">
                    <legend class="sr">Jenis penyelesaian</legend>
                    @foreach (['replacement' => ['Ganti barang', 'Pengganti diantar kurir'], 'refund' => ['Uang kembali', 'Pedagang mengunggah bukti transfer']] as $nilai => [$judul, $uraian])
                        <div>
                            <input type="radio" name="type" id="type_{{ $nilai }}" value="{{ $nilai }}" @checked(old('type', 'replacement') === $nilai)>
                            <label for="type_{{ $nilai }}"><b>{{ $judul }}</b><span>{{ $uraian }}</span></label>
                        </div>
                    @endforeach
                </fieldset>
                <div class="field">
                    <label for="reason">Ceritakan masalahnya</label>
                    <textarea @class(['input', 'err' => $errors->has('reason')]) id="reason" name="reason" maxlength="1000" required>{{ old('reason') }}</textarea>
                    @error('reason') <div class="hint err">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="evidence">Foto bukti</label>
                    <div class="drop">
                        <span>JPG, PNG, atau WebP, maksimal 40 MB</span>
                        <input type="file" id="evidence" name="evidence" accept="image/jpeg,image/png,image/webp" required>
                    </div>
                    @error('evidence') <div class="hint err">{{ $message }}</div> @enderror
                </div>
                <button type="submit" class="btn">Kirim pengajuan</button>
            </form>
            <div class="soft">
                @foreach ($order->items as $item)
                    <x-baris-barang :item="$item" />
                @endforeach
                <h2 class="h2">Setelah dikirim</h2>
                <ol class="log">
                    <li><b>Pedagang meninjau</b><span>Disetujui otomatis setelah {{ config('pemantauan.batas_respons_return_hari') }} hari</span></li>
                    <li><b>Kurir menjemput barang</b></li>
                    <li><b>Pedagang menerima</b></li>
                    <li><b>Pengganti atau uang dikirim</b></li>
                    <li><b>Kamu mengonfirmasi</b></li>
                </ol>
            </div>
        </div>
    </div>
@endsection
