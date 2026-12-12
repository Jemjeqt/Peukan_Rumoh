@props(['review', 'keterangan' => null])
<div class="speech">
    <span class="avatar">{{ mb_strtoupper(mb_substr($review->user->name ?? 'P', 0, 2)) }}</span>
    <div>
        <b>{{ $review->user->name ?? 'Pembeli' }}</b>
        <span class="stars" aria-label="{{ $review->rating }} dari 5 bintang">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
        <p>{{ $review->comment ?: 'Tanpa komentar.' }}</p>
        <small>{{ $keterangan ?? $review->created_at->translatedFormat('d M Y') }}</small>
        @if ($review->reply)
            <div class="reply">
                <b>Balasan toko</b>
                <p>{{ $review->reply }}</p>
            </div>
        @endif
        {{ $slot ?? '' }}
    </div>
</div>
