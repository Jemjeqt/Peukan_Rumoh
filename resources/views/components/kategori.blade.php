@props(['kategori'])
<div class="cats">
    @foreach ($kategori as $item)
        <a href="{{ route('shop.index', ['category' => $item->name]) }}">
            @if ($item->contoh?->image_url)
                <img class="pic" src="{{ $item->contoh->image_url }}" alt="">
            @else
                <span class="pic noimg">{{ mb_substr($item->name, 0, 1) }}</span>
            @endif
            {{ $item->name }}
        </a>
    @endforeach
</div>
