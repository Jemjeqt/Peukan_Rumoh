@props(['return'])
@php
    $ke = ['pending' => 0, 'approved' => 1, 'pickup' => 1, 'delivering' => 2, 'received' => 3, 'replacement_shipping' => 3, 'replacement_delivered' => 4, 'refund_sent' => 4, 'refund_confirmed' => 4, 'completed' => 5][$return->status] ?? null;
    $kirim = $return->type === 'replacement' ? 'Pengganti dikirim' : 'Uang dikirim';
@endphp
@if ($ke !== null)
    <x-tahapan :nama="['Diajukan', 'Dijemput', 'Diterima toko', $kirim, 'Selesai']" :ke="$ke" {{ $attributes }} />
@endif
