@props(['langkah'])
<ol {{ $attributes->class('log') }}>
    @foreach ($langkah as $label => $waktu)
        <li @class(['on' => $waktu])>
            <b>{{ $label }}</b>
            <span>{{ $waktu ? $waktu->translatedFormat('d M Y, H:i') : 'Belum' }}</span>
        </li>
    @endforeach
</ol>
