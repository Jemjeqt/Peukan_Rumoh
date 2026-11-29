@props(['model'])
@php($warna = ['warning' => 'warn', 'primary' => 'warn', 'secondary' => 'ok', 'info' => 'info', 'success' => '', 'danger' => 'bad'][$model->status_badge] ?? '')
<span {{ $attributes->class(['chip', $warna]) }}>{{ $model->status_label }}</span>
