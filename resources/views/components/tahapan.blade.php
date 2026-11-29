@props(['nama', 'ke'])
<ol {{ $attributes->class('walk') }}>
    @foreach ($nama as $i => $label)
        <li @class(['done' => $i < $ke, 'now' => $i === $ke])>{{ $label }}</li>
    @endforeach
</ol>
