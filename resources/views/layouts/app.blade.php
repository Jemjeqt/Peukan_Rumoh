@extends('layouts.base')

@section('body')
    @hasSection('cover')
        <div class="cover">
            @include('partials.navbar')
            @yield('cover')
        </div>
    @else
        @include('partials.navbar')
    @endif
    @yield('lead')

    <main class="@yield('page_class', 'page')">
        @include('partials.flash')
        @yield('content')
    </main>

    <script>
        // Tambah ke keranjang tanpa memuat ulang halaman.
        document.querySelectorAll('.form-beli').forEach(form => form.addEventListener('submit', async event => {
            event.preventDefault();
            const tombol = form.querySelector('[type=submit]');
            const pesan = document.getElementById('kabar-beli');
            tombol.disabled = true;
            try {
                const jawaban = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form),
                });
                if (!jawaban.ok) {
                    const isi = await jawaban.json().catch(() => ({}));
                    throw new Error(isi.message || 'Gagal menambahkan produk. Muat ulang halaman lalu coba lagi.');
                }
                location.reload();
            } catch (galat) {
                pesan.textContent = galat.message;
                pesan.hidden = false;
                tombol.disabled = false;
            }
        }));
    </script>
    <div id="kabar-beli" class="flash bad toast" role="alert" hidden></div>
@endsection
