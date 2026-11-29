@extends('layouts.akun')

@section('title', 'Kata sandi baru')

@section('content')
    <h1>Kata sandi baru</h1>
    <p>Minimal 8 karakter.</p>
    @include('partials.flash')
    <form method="POST" action="{{ route('password.update') }}" onsubmit="this.querySelector('button').disabled = true">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="field">
            <label for="email">Email</label>
            <input class="input" type="email" id="email" name="email" value="{{ $email ?? old('email') }}" readonly required>
        </div>
        <div class="field">
            <label for="password">Kata sandi baru</label>
            <input class="input" type="password" id="password" name="password" autocomplete="new-password" required autofocus>
        </div>
        <div class="field">
            <label for="password_confirmation">Ulangi kata sandi</label>
            <input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
        </div>
        <button type="submit" class="btn w">Simpan kata sandi</button>
    </form>
@endsection

@section('under')
    <a href="{{ route('login') }}">Kembali ke halaman masuk</a>
@endsection
