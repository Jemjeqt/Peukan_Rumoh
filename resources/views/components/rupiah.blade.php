@props(['nilai'])
<span {{ $attributes->class('num') }}>Rp {{ number_format($nilai, 0, ',', '.') }}</span>
