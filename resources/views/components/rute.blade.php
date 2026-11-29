@props(['dari', 'ke'])
<div class="route">
    @foreach ([$dari, $ke] as $titik)
        <div class="stop">
            <i aria-hidden="true">{{ mb_strtoupper(mb_substr($titik['nama'], 0, 2)) }}</i>
            <small>{{ $titik['label'] }}</small>
            <h3>{{ $titik['nama'] }}</h3>
            <p>
                {{ $titik['alamat'] ?: 'Alamat belum diisi' }}
                @if ($titik['telepon'])
                    · <a href="tel:{{ $titik['telepon'] }}">{{ $titik['telepon'] }}</a>
                @endif
            </p>
            @if ($titik['orang'])
                <a href="{{ route('chat.show', $titik['orang']) }}" class="btn btn-ghost btn-sm">Chat</a>
            @endif
        </div>
    @endforeach
</div>
