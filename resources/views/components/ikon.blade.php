@props(['nama'])
@php
    $jalur = [
        'rumah' => '<path d="M3 11 12 4l9 7"/><path d="M5.5 11v9h13v-9"/><path d="M9.5 20v-5h5v5"/>',
        'kisi' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.6"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.6"/>',
        'kotak' => '<path d="M4 8.5 12 4l8 4.5v7L12 20l-8-4.5z"/><path d="M4 8.5 12 13l8-4.5M12 13v7"/>',
        'struk' => '<path d="M6 3.5h12v17l-3-2-3 2-3-2-3 2z"/><path d="M9 8.5h6M9 12.5h4"/>',
        'balik' => '<path d="M9 5 4.5 9.5 9 14"/><path d="M4.5 9.5H14a5.5 5.5 0 0 1 0 11h-3"/>',
        'bintang' => '<path d="m12 4 2.4 5 5.6.8-4 3.9 1 5.5L12 16.6 7 19.2l1-5.5-4-3.9 5.6-.8z"/>',
        'pesan' => '<path d="M4 5h16v11H9l-5 4z"/>',
        'orang' => '<circle cx="12" cy="8.5" r="3.8"/><path d="M4.8 20c.6-3.6 3.5-5.6 7.2-5.6s6.6 2 7.2 5.6"/>',
        'keluar' => '<path d="M15 5H6v14h9"/><path d="M12 12h8M17 8.5l3.5 3.5L17 15.5"/>',
        'keranjang' => '<path d="M3 9h18l-2 10.5H5z"/><path d="M8 9l3-5.5M16 9l-3-5.5M9.5 13v3M14.5 13v3"/>',
        'cari' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5M8 10.5h5"/>',
        'truk' => '<path d="M2.5 6.5h11v10h-11zM13.5 10h4.5l3.5 3.5v3h-8"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
        'dompet' => '<path d="M4 7.5h14.5a1.5 1.5 0 0 1 1.5 1.5v9a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18V6a1.5 1.5 0 0 1 1.5-1.5H17"/><path d="M15.5 13.5h1"/>',
        'panah-kiri' => '<path d="M14.500 5 7.500 12l7 7"/><path d="M8 12h12"/>',
        'unduh' => '<path d="M12 4v11M7.5 10.5 12 15l4.5-4.5M5 19.5h14"/>',
        'lonceng' => '<path d="M6 16.5V11a6 6 0 0 1 12 0v5.500l1.500 1.500h-15z"/><path d="M10 20.5a2.2 2.2 0 0 0 4 0"/>',
    ];
@endphp
<svg viewBox="0 0 24 24" aria-hidden="true">{!! $jalur[$nama] !!}</svg>
