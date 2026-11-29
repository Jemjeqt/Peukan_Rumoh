@props(['status', 'ringkas' => false])
@php($ke = ['pending' => 0, 'paid' => 0, 'processing' => 1, 'ready_pickup' => 2, 'shipped' => 3, 'delivered' => 4, 'completed' => 6][$status] ?? null)
@if ($ke !== null)
    @if ($ringkas)
        <x-jalur :ke="$ke" />
    @else
        <x-tahapan :nama="['Dibayar', 'Diproses', 'Siap diambil', 'Dikirim', 'Konfirmasi', 'Selesai']" :ke="$ke" {{ $attributes }} />
    @endif
@endif
