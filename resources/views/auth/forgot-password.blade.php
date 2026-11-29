@extends('layouts.akun')

@section('title', 'Lupa kata sandi')

@section('content')
    <h1>Lupa kata sandi?</h1>
    <p>Isi emailmu. Link untuk membuat sandi baru dikirim ke sana.</p>
    @include('partials.flash')
    <form method="POST" action="{{ route('password.email') }}" onsubmit="this.querySelector('button').disabled = true">
        @csrf
        <div class="field">
            <label for="email">Email</label>
            <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
        </div>
        <button type="submit" class="btn w">Kirim link</button>
    </form>
@endsection

@section('under')
    <a href="{{ route('login') }}">Kembali ke halaman masuk</a>
@endsection
