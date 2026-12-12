@extends('layouts.dashboard')

@section('title', 'Ulasan')
@section('page_title', 'Kata pembeli')
@section('page_subtitle', 'Ulasan untuk produk tokomu.')

@section('content')
    <form method="GET" class="filters">
        <select name="rating" class="input" aria-label="Rating" onchange="this.form.submit()">
            <option value="">Semua rating</option>
            @for ($i = 5; $i >= 1; $i--)
                <option value="{{ $i }}" @selected(request('rating') == $i)>{{ $i }} bintang</option>
            @endfor
        </select>
        <select name="product_id" class="input" aria-label="Produk" onchange="this.form.submit()">
            <option value="">Semua produk</option>
            @foreach ($products as $product)
                <option value="{{ $product->id }}" @selected(request('product_id') == $product->id)>{{ $product->name }} ({{ $product->reviews_count }} ulasan)</option>
            @endforeach
        </select>
        @if (request('rating') || request('product_id'))
            <a href="{{ route('pedagang.reviews.index') }}">Hapus filter</a>
        @endif
        <noscript><button type="submit" class="btn btn-sm">Terapkan</button></noscript>
    </form>

    <div class="duo flip">
        <div class="soft">
            <div class="score">{{ number_format($stats['average'], 1, ',', '.') }}</div>
            <p class="sub">dari {{ $stats['total'] }} ulasan</p>
            <div class="gap"></div>
            @foreach ([5, 4, 3, 2, 1] as $rating)
                <div class="dist">
                    <b>{{ $rating }}</b>
                    <div class="bar"><i style="width: {{ $stats['total'] ? round($stats['count_' . $rating] / $stats['total'] * 100) : 0 }}%"></i></div>
                    <span>{{ $stats['count_' . $rating] }}</span>
                </div>
            @endforeach
            <div class="gap"></div>
            <div class="note">Rating di bawah {{ number_format(config('pemantauan.rating_minimal'), 1, ',', '.') }} dari minimal {{ config('pemantauan.ulasan_minimal') }} ulasan menangguhkan akun {{ config('pemantauan.lama_penangguhan_hari') }} hari.</div>
        </div>
        <div>
            @forelse ($reviews as $review)
                @php($galat = $errors->getBag('balasan' . $review->id))
                <x-ulasan :review="$review" :keterangan="($review->product->name ?? 'Produk') . ', pesanan #' . $review->order_id . ', ' . $review->created_at->translatedFormat('d M Y')">
                    <details class="reply-form" @if ($galat->any()) open @endif>
                        <summary class="btn btn-ghost btn-sm">{{ $review->reply ? 'Ubah balasan' : 'Balas' }}</summary>
                        <form action="{{ route('pedagang.reviews.reply', $review) }}" method="POST">
                            @csrf
                            <div class="field">
                                <label for="reply-{{ $review->id }}">Balasan, maksimal 500 karakter</label>
                                <textarea class="input" id="reply-{{ $review->id }}" name="reply" maxlength="500" required>{{ $review->reply }}</textarea>
                                @if ($galat->any()) <div class="hint err">{{ $galat->first('reply') }}</div> @endif
                            </div>
                            <button type="submit" class="btn btn-sm">Kirim balasan</button>
                        </form>
                    </details>
                </x-ulasan>
            @empty
                <x-kosong ikon="bintang" judul="Belum ada ulasan">
                    Ulasan dari pembeli tampil di sini.
                </x-kosong>
            @endforelse
            {{ $reviews->withQueryString()->links('partials.pagination') }}
        </div>
    </div>
@endsection
