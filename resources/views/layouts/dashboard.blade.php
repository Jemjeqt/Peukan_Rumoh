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
                <div class="head-title">
                    @hasSection('back_url')
                        <a href="@yield('back_url')" class="back" aria-label="@yield('back_label', 'Kembali')"><x-ikon nama="panah-kiri" /></a>
                    @endif
                    <div>
                        <h1 class="h1">@yield('page_title', 'Dashboard')</h1>
                        @hasSection('page_subtitle')
                            <p class="sub">@yield('page_subtitle')</p>
                        @endif
                    </div>
                </div>
                @yield('header_actions')
            </header>
            @yield('content')
        </main>
    </div>
    <a id="kabar-notifikasi" class="flash info toast" href="{{ route('notifications.index') }}" role="status" hidden></a>
    <script>
        // Cek notifikasi baru selama halaman terbuka.
        (() => {
            const menu = document.getElementById('menu-notifikasi');
            const kabar = document.getElementById('kabar-notifikasi');
            let terakhir = {{ auth()->user()->unreadNotifications()->count() }};
            setInterval(async () => {
                if (document.hidden) return;
                const jawaban = await fetch(@js(route('notifications.unread')), { headers: { 'Accept': 'application/json' } }).catch(() => null);
                if (!jawaban?.ok) return;
                const { count, latest } = await jawaban.json();
                let angka = menu.querySelector('.count');
                if (!angka) {
                    angka = menu.appendChild(document.createElement('span'));
                    angka.className = 'count';
                }
                angka.textContent = count;
                angka.hidden = count === 0;
                if (count > terakhir) {
                    kabar.textContent = latest;
                    kabar.hidden = false;
                }
                terakhir = count;
            }, 30000);
        })();
    </script>
@endsection
