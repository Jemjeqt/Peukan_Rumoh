@extends('layouts.akun')

@section('title', 'Daftar')

@section('content')
    <h1>Buat akun</h1>
    <p>Pedagang dan kurir aktif setelah email terverifikasi dan data lengkap.</p>
    @include('partials.flash')
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <fieldset class="seg">
            <legend class="sr">Daftar sebagai</legend>
            @foreach (['pembeli' => 'Pembeli', 'pedagang' => 'Pedagang', 'kurir' => 'Kurir'] as $nilai => $label)
                <div>
                    <input type="radio" name="role" id="role_{{ $nilai }}" value="{{ $nilai }}" @checked(old('role', 'pembeli') === $nilai)>
                    <label for="role_{{ $nilai }}">{{ $label }}</label>
                </div>
            @endforeach
        </fieldset>
        <div class="field">
            <label for="name">Nama lengkap</label>
            <input class="input" id="name" name="name" value="{{ old('name') }}" autocomplete="name" required autofocus>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
        </div>
        <div class="row2" data-peran="pedagang kurir">
            <div class="field">
                <label for="phone">Nomor telepon</label>
                <input class="input" id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel">
            </div>
            <div class="field">
                <label for="address">Alamat</label>
                <input class="input" id="address" name="address" value="{{ old('address') }}" autocomplete="street-address">
            </div>
        </div>
        <div data-peran="pedagang">
            <div class="field">
                <label for="store_name">Nama toko</label>
                <input class="input" id="store_name" name="store_name" value="{{ old('store_name') }}">
            </div>
            <div class="field">
                <label for="store_description">Deskripsi toko</label>
                <input class="input" id="store_description" name="store_description" value="{{ old('store_description') }}">
            </div>
        </div>
        <div class="row2">
            <div class="field">
                <label for="password">Kata sandi</label>
                <input class="input" type="password" id="password" name="password" autocomplete="new-password" required>
            </div>
            <div class="field">
                <label for="password_confirmation">Ulangi kata sandi</label>
                <input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
            </div>
        </div>
        <button type="submit" class="btn w">Daftar</button>
    </form>
@endsection

@section('under')
    Sudah punya akun? <a href="{{ route('login') }}">Masuk</a>
@endsection

@section('scripts')
    <script>
        function tampilkanSesuaiPeran() {
            const peran = document.querySelector('input[name=role]:checked').value;
            document.querySelectorAll('[data-peran]').forEach(bagian => {
                bagian.style.display = bagian.dataset.peran.split(' ').includes(peran) ? '' : 'none';
            });
        }
        document.querySelectorAll('input[name=role]').forEach(radio => radio.addEventListener('change', tampilkanSesuaiPeran));
        tampilkanSesuaiPeran();
    </script>
@endsection
