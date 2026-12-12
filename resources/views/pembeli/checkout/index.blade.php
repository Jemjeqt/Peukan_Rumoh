@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
    <div class="page narrow">
        <x-tahapan :nama="['Keranjang', 'Alamat', 'Pembayaran', 'Selesai']" :ke="1" />
        <form action="{{ route('checkout.process') }}" method="POST" class="duo" onsubmit="this.querySelector('[type=submit]').disabled = true">
            @csrf
            <div>
                <h1 class="h1">Diantar ke mana?</h1>
                <div class="gap"></div>
                <div class="field">
                    <label for="shipping_address">Alamat lengkap</label>
                    <textarea class="input" id="shipping_address" name="shipping_address" required>{{ old('shipping_address', auth()->user()->address) }}</textarea>
                </div>
                <div class="field">
                    <label for="phone">Nomor telepon</label>
                    <input class="input" type="tel" id="phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" required>
                </div>
                <div class="field">
                    <label for="payment_method">Metode pembayaran</label>
                    <select class="input" id="payment_method" name="payment_method" required>
                        @foreach (['bank_transfer' => 'Transfer bank', 'e_wallet' => 'Dompet digital', 'cash' => 'Tunai'] as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('payment_method', 'bank_transfer') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="notes">Catatan untuk pedagang dan kurir (opsional)</label>
                    <textarea class="input" id="notes" name="notes">{{ old('notes') }}</textarea>
                </div>
                <div class="note">Bayar dalam {{ config('pemantauan.batas_bayar_jam') }} jam. Setelah dibayar, pedagang punya {{ config('pemantauan.batas_proses_jam') }} jam untuk memproses, lalu {{ config('pemantauan.batas_siap_jam') }} jam untuk menyiapkan.</div>
            </div>
            <div class="bag">
                <h3>Pesananmu</h3>
                @foreach ($cartItems as $item)
                    <div class="row">
                        <x-foto :produk="$item->product" class="thumb" />
                        <div class="t">
                            <b>{{ $item->product->name }}</b>
                            <span>{{ $item->quantity }} × Rp {{ number_format($item->product->price, 0, ',', '.') }}</span>
                        </div>
                        <b><x-rupiah :nilai="$item->subtotal" /></b>
                    </div>
                @endforeach
                <div class="gap"></div>
                <div class="kv"><span>Subtotal produk</span><b><x-rupiah :nilai="$subtotal" /></b></div>
                <div class="kv"><span>Ongkos kirim</span><b><x-rupiah :nilai="$shippingCost" /></b></div>
                <div class="kv total"><span>Total bayar</span><x-rupiah :nilai="$total" /></div>
                @if ($storeCount > 1)
                    <div class="note">Belanja dari {{ $storeCount }} toko dibuat menjadi {{ $storeCount }} pesanan. Ongkos kirim dihitung per pesanan.</div>
                @endif
                <button type="submit" class="btn w">Buat pesanan</button>
            </div>
        </form>
    </div>
@endsection
