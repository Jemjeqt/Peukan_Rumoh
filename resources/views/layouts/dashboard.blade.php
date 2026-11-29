@extends('layouts.base')

@section('body')
    <div class="work">
        <nav class="rail" aria-label="Menu panel">
            <span class="mark" aria-hidden="true"><x-ikon nama="rumah" /></span>
            @if (auth()->user()->isPedagang())
                @include('pedagang.partials.sidebar-menu')
            @else
                @include('kurir.partials.sidebar-menu')
            @endif
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"><x-ikon nama="keluar" />Keluar</button>
            </form>
        </nav>
        <main class="stage">
            @include('partials.flash')
            @include('partials.status-akun')
            <header class="head-row">
                <div>
                    <h1 class="h1">@yield('page_title', 'Dashboard')</h1>
                    @hasSection('page_subtitle')
                        <p class="sub">@yield('page_subtitle')</p>
                    @endif
                </div>
                @yield('header_actions')
            </header>
            @yield('content')
        </main>
    </div>
@endsection
