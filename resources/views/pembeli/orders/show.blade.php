@extends('layouts.app')

@section('title', 'Pesanan #' . $order->id)

@section('content')
    @php
        $penjual = $order->items->map(fn ($item) => $item->product?->user)->filter()->unique('id');
    @endphp
    <div class="page narrow">
        <div class="sub"><a href="{{ route('pembeli.orders.index') }}">Pesanan</a> / #{{ $order->id }}</div>
        <h1 class="h1">Pesanan #{{ $order->id }}: <em>{{ $order->status_label }}</em></h1>
        <p class="sub">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</p>
        @if ($order->cancel_reason)
            <div class="gap"></div>
            <div class="flash bad">Dibatalkan otomatis: {{ $order->cancel_reason }}</div>
        @endif
        <x-tahapan-pesanan :status="$order->status" />

        <div class="duo">
            <div>
                @foreach ($order->items as $item)
                    <x-baris-barang :item="$item" />
                    @if ($order->status === 'completed' && $item->product)
                        @php($ulasan = $item->product->reviews->first())
                        @if ($ulasan)
                            <p class="sub">Ulasanmu: <span class="stars">{{ str_repeat('★', $ulasan->rating) }}{{ str_repeat('☆', 5 - $ulasan->rating) }}</span> {{ $ulasan->comment }}</p>
                        @else
                            <details class="review">
                                <summary class="btn btn-ghost btn-sm">Beri ulasan</summary>
                                <form action="{{ route('pembeli.orders.review', $order) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $item->product_id }}">
                                    <fieldset class="rate">
                                        <legend class="sr">Rating untuk {{ $item->product_name }}</legend>
                                        @for ($i = 5; $i >= 1; $i--)
                                            <input type="radio" name="rating" id="rating_{{ $item->id }}_{{ $i }}" value="{{ $i }}" @checked($i === 5)>
                                            <label for="rating_{{ $item->id }}_{{ $i }}" title="{{ $i }} bintang">★<span class="sr">{{ $i }} bintang</span></label>
                                        @endfor
                                    </fieldset>
                                    <div class="field">
                                        <label for="comment_{{ $item->id }}">Komentar (opsional, maksimal 500 karakter)</label>
                                        <textarea class="input" id="comment_{{ $item->id }}" name="comment" maxlength="500"></textarea>
                                    </div>
                                    <button type="submit" class="btn">Kirim ulasan</button>
                                </form>
                            </details>
                        @endif
                    @endif
                @endforeach
                <div class="gap"></div>
                <x-ringkasan :order="$order" />

                @if ($return)
                    <h2 class="h2">Return: {{ $return->status_label }}</h2>
                    <x-tahapan-return :return="$return" />
                    <div class="gap"></div>
                    <div class="quote"><q>{{ $return->reason }}</q><span>{{ $return->type_label }}</span></div>
                    @if ($return->evidence)
                        <div class="gap"></div>
                        <img src="{{ $return->evidence_url }}" alt="Foto bukti return" class="photo">
                    @endif
                    @if ($return->status === 'rejected')
                        <div class="gap"></div>
                        <div class="flash bad">Ditolak pedagang: {{ $return->rejection_notes ?? 'Tidak ada catatan' }}</div>
                    @endif
                    <div class="gap"></div>
                    <x-riwayat-return :return="$return" />
                @endif

                <h2 class="h2">Perjalanan pesanan</h2>
                <x-riwayat :langkah="['Pesanan dibuat' => $order->created_at, 'Dibayar' => $order->paid_at, 'Kurir ditugaskan' => $order->kurir_assigned_at, 'Diambil kurir' => $order->picked_up_at, 'Sampai' => $order->delivered_at]" />
            </div>

            <div>
                @if ($order->status === 'pending')
                    <div class="bag">
                        <h3>Menunggu pembayaran</h3>
                        <a href="{{ route('checkout.pay-order', $order) }}" class="btn w">Bayar sekarang</a>
                        <div class="note">Batas {{ $order->created_at->addHours(config('pemantauan.batas_bayar_jam'))->translatedFormat('d M Y, H:i') }}. Lewat batas, pesanan dibatalkan.</div>
                    </div>
                @elseif ($order->status === 'delivered')
                    <div class="bag">
                        <h3>Barangnya sudah di tanganmu?</h3>
                        <p class="sub">Konfirmasi setelah barang diterima.</p>
                        <form action="{{ route('pembeli.orders.confirm-delivery', $order) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn w">Pesanan diterima</button>
                        </form>
                        @if ($order->delivered_at)
                            <div class="note">Selesai otomatis {{ $order->delivered_at->addDays(config('pemantauan.batas_konfirmasi_hari'))->translatedFormat('d M Y, H:i') }}.</div>
                        @endif
                    </div>
                @elseif ($return?->status === 'replacement_delivered')
                    <div class="bag">
                        <h3>Penggantinya sudah diantar</h3>
                        <form action="{{ route('pembeli.orders.confirm-replacement', $order) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn w">Konfirmasi pengganti diterima</button>
                        </form>
                    </div>
                @elseif ($return?->status === 'refund_sent')
                    <div class="bag">
                        <h3>Uang kembalimu sudah dikirim</h3>
                        @if ($return->refund_proof)
                            <p><a href="{{ $return->refund_proof_url }}" target="_blank" rel="noopener"><img src="{{ $return->refund_proof_url }}" alt="Bukti transfer" class="photo"></a></p>
                        @endif
                        <form action="{{ route('pembeli.orders.confirm-refund', $order) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn w">Konfirmasi uang diterima</button>
                        </form>
                    </div>
                @elseif ($order->status === 'completed' && !$return)
                    <div class="bag">
                        <h3>Ada masalah dengan pesanan ini?</h3>
                        <p class="sub">Return bisa diajukan satu kali per pesanan.</p>
                        <a href="{{ route('pembeli.orders.return', $order) }}" class="btn btn-danger w">Ajukan return</a>
                    </div>
                @endif

                @foreach ($penjual as $toko)
                    <div class="seller">
                        <span class="avatar">{{ mb_strtoupper(mb_substr($toko->store_name ?? $toko->name, 0, 2)) }}</span>
                        <div><b>{{ $toko->store_name ?? $toko->name }}</b><span>{{ $toko->phone }}</span></div>
                        <a href="{{ route('chat.show', ['user' => $toko->id, 'order_id' => $order->id]) }}" class="btn btn-ghost btn-sm">Chat</a>
                    </div>
                @endforeach
                @if ($order->kurir)
                    <div class="seller">
                        <span class="avatar">{{ mb_strtoupper(mb_substr($order->kurir->name, 0, 2)) }}</span>
                        <div><b>{{ $order->kurir->name }}</b><span>Kurir, {{ $order->kurir->phone }}</span></div>
                        <a href="{{ route('chat.show', $order->kurir) }}" class="btn btn-ghost btn-sm">Chat</a>
                    </div>
                @endif

                <h2 class="h2">Dikirim ke</h2>
                <div class="kv"><span>Penerima</span><b>{{ $order->user->name }}</b></div>
                <div class="kv"><span>Telepon</span><b>{{ $order->phone ?? '-' }}</b></div>
                <div class="kv"><span>Alamat</span><b>{{ $order->shipping_address ?? '-' }}</b></div>
                @if ($order->notes)
                    <div class="kv"><span>Catatan</span><b>{{ $order->notes }}</b></div>
                @endif
                <div class="kv"><span>Metode bayar</span><b>{{ ucfirst($order->payment_method ?? '-') }}</b></div>
            </div>
        </div>
    </div>
@endsection
