@props(['harian'])
@php
    $puncak = max(1, collect($harian)->max('amount'));
    $titik = [];
    foreach (array_values($harian) as $i => $hari) {
        $titik[] = ['x' => 40 + $i * 115, 'y' => round(165 - ($hari['amount'] / $puncak) * 120), 'hari' => $hari];
    }
    $garis = 'M' . $titik[0]['x'] . ',' . $titik[0]['y'];
    for ($i = 1; $i < count($titik); $i++) {
        $a = $titik[$i - 1];
        $b = $titik[$i];
        $garis .= " C" . ($a['x'] + 57) . ",{$a['y']} " . ($b['x'] - 57) . ",{$b['y']} {$b['x']},{$b['y']}";
    }
@endphp
<div class="wave">
    <svg viewBox="0 0 770 200" role="img" aria-label="Pendapatan 7 hari terakhir, dalam rupiah">
        <path d="{{ $garis }} L{{ end($titik)['x'] }},175 L{{ $titik[0]['x'] }},175 Z" fill="#E4F1EC" />
        <path d="{{ $garis }}" fill="none" stroke="#0E7C6B" stroke-width="3" />
        @foreach ($titik as $t)
            <circle cx="{{ $t['x'] }}" cy="{{ $t['y'] }}" r="5" fill="#fff" stroke="#0E7C6B" stroke-width="3" />
            <text class="v" x="{{ $t['x'] }}" y="{{ $t['y'] - 14 }}" text-anchor="middle">{{ number_format($t['hari']['amount'], 0, ',', '.') }}</text>
            <text x="{{ $t['x'] }}" y="194" text-anchor="middle">{{ $t['hari']['date'] }}</text>
        @endforeach
    </svg>
</div>
