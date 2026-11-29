@props(['sub' => 'Pasar di rumah'])
<a href="{{ route('welcome') }}" {{ $attributes->class('brand') }}>
    <span class="mark" aria-hidden="true"><x-ikon nama="rumah" /></span>
    <span><b>Peukan Rumoh</b><small>{{ $sub }}</small></span>
</a>
