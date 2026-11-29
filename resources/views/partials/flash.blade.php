@foreach (['success' => '', 'error' => 'bad', 'warning' => 'warn', 'info' => 'info'] as $kunci => $kelas)
    @if (session($kunci))
        <div class="flash {{ $kelas }}" role="status">{{ session($kunci) }}</div>
    @endif
@endforeach
@if ($errors->any())
    <div class="flash bad" role="alert">
        <div>
            @foreach ($errors->all() as $pesan)
                <div>{{ $pesan }}</div>
            @endforeach
        </div>
    </div>
@endif
