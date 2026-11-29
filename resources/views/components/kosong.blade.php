@props(['ikon', 'judul'])
<div class="empty">
    <div class="empty-icon"><x-ikon :nama="$ikon" /></div>
    <h2 class="h1">{{ $judul }}</h2>
    <div class="sub">{{ $slot }}</div>
    {{ $aksi ?? '' }}
</div>
