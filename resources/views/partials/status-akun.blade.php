@php
    $akun = auth()->user();
    $kurang = $akun->is_approved ? [] : \App\Support\Pemantau::missingRequirements($akun);
    $pelanggaran = $akun->isSuspended() ? \App\Models\Violation::where('user_id', $akun->id)->latest()->limit(5)->get() : collect();
    $jenisPelanggaran = ['pesanan_tidak_diproses' => 'Pesanan tidak diproses', 'pengiriman_tidak_diambil' => 'Pengiriman tidak diambil'];
@endphp

@if ($kurang)
    <div class="flash warn">
        <div>
            <strong>Akun belum aktif.</strong> Lengkapi: {{ implode(', ', $kurang) }}.
            <a href="{{ route('profile.index') }}">Buka pengaturan akun</a>
        </div>
        @unless ($akun->hasVerifiedEmail())
            <form action="{{ route('verification.send') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="btn btn-ghost btn-sm">Kirim ulang email verifikasi</button>
            </form>
        @endunless
    </div>
@endif

@if ($akun->isSuspended())
    <div class="flash bad">
        <div>
            <strong>Akun ditangguhkan sampai {{ $akun->suspended_until->translatedFormat('d M Y H:i') }}.</strong>
            {{ $akun->isPedagang() ? 'Produk Anda disembunyikan dari toko.' : 'Anda tidak menerima tugas baru.' }}
            Pesanan dan tugas yang sedang berjalan tetap harus diselesaikan.
            @foreach ($pelanggaran as $catatan)
                <div>{{ $jenisPelanggaran[$catatan->type] ?? $catatan->type }}, pesanan #{{ $catatan->order_id }}, {{ $catatan->created_at->translatedFormat('d M Y') }}</div>
            @endforeach
        </div>
    </div>
@endif
