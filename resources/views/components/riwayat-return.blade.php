@props(['return'])
@php
    $langkah = ['Diajukan' => $return->created_at];
    if ($return->status !== 'rejected') {
        $langkah += [
            'Disetujui' => $return->approved_at,
            'Dijemput kurir' => $return->picked_up_at,
            'Diterima pedagang' => $return->received_at,
        ];
        $langkah += $return->type === 'replacement'
            ? ['Pengganti dikirim' => $return->replacement_shipped_at, 'Pengganti sampai' => $return->replacement_delivered_at]
            : ['Uang dikirim' => $return->refund_sent_at];
        $langkah['Selesai'] = $return->completed_at;
    }
@endphp
<x-riwayat :langkah="$langkah" />
