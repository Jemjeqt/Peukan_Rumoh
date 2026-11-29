@props(['produk' => null, 'src' => null])
@php($alamat = $src ?? $produk?->image_url)
@if ($alamat)
    <img src="{{ $alamat }}" alt="{{ $produk?->name }}" loading="lazy" {{ $attributes }}>
@else
    <span {{ $attributes->class('noimg') }}>Tanpa foto</span>
@endif
