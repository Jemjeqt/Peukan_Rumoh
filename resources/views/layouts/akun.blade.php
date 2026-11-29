@extends('layouts.base')

@section('body')
    <main class="auth">
        <x-brand />
        <div class="faces" aria-hidden="true">
            @foreach (['tomat', 'wortel', 'minyak'] as $foto)
                <img src="{{ asset("images/pasar/$foto.jpg") }}" alt="">
            @endforeach
        </div>
        <div class="sheet">
            @yield('content')
        </div>
        <div class="under">@yield('under')</div>
    </main>
@endsection
