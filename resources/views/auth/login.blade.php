@extends('layouts.akun')

@section('title', 'Masuk')

@section('content')
    <h1>Selamat datang lagi</h1>
    <p>Masuk untuk lanjut belanja, berjualan, atau mengantar.</p>
    @include('partials.flash')
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="field">
            <label for="email">Email</label>
            <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" required autofocus>
        </div>
        <div class="field">
            <label for="password">Kata sandi</label>
            <input class="input" type="password" id="password" name="password" autocomplete="current-password" required>
        </div>
        <div class="head-row field">
            <label class="check"><input type="checkbox" name="remember"> Ingat saya</label>
            <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
        </div>
        <button type="submit" class="btn w">Masuk</button>
    </form>
@endsection

@section('under')
    Belum punya akun? <a href="{{ route('register') }}">Daftar</a>
@endsection
