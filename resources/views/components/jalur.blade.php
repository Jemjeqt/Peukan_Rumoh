@props(['ke', 'banyak' => 6])
<div class="dots" aria-hidden="true">
    @for ($i = 0; $i < $banyak; $i++)
        <i @class(['done' => $i < $ke, 'now' => $i === $ke])></i>
    @endfor
</div>
