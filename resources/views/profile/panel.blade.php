@extends('layouts.dashboard')

@section('title', 'Profil')
@section('page_title', $user->isPedagang() ? ($user->store_name ?: $user->name) : $user->name)
@section('page_subtitle', $user->email . ', bergabung ' . $user->created_at->translatedFormat('M Y'))
@section('header_actions')
    <span class="chip {{ $user->is_approved ? 'ok' : 'warn' }}">{{ $user->is_approved ? 'Akun aktif' : 'Belum aktif' }}</span>
@endsection

@section('content')
    <div class="duo even">
        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if ($user->isPedagang())
                <h2 class="h2">Tentang toko</h2>
                <div class="field"><label for="store_name">Nama toko</label><input class="input" id="store_name" name="store_name" value="{{ old('store_name', $user->store_name) }}"></div>
                <div class="field"><label for="store_description">Deskripsi toko</label><textarea class="input" id="store_description" name="store_description">{{ old('store_description', $user->store_description) }}</textarea></div>
                <div class="field">
                    <label for="store_logo">Logo toko (maksimal 2 MB)</label>
                    @if ($user->store_logo)
                        <p><span class="avatar xl"><img src="{{ asset('storage/' . $user->store_logo) }}" alt="Logo toko"></span></p>
                    @endif
                    <input type="file" class="input" id="store_logo" name="store_logo" accept="image/*">
                </div>
            @endif
            <h2 class="h2">Data akun</h2>
            <div class="field"><label for="name">Nama lengkap</label><input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
            <div class="field"><label for="email">Email</label><input class="input" type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required></div>
            <div class="field"><label for="phone">Nomor telepon</label><input class="input" id="phone" name="phone" value="{{ old('phone', $user->phone) }}"></div>
            <div class="field"><label for="address">Alamat</label><textarea class="input" id="address" name="address">{{ old('address', $user->address) }}</textarea></div>
            <button type="submit" class="btn">Simpan perubahan</button>
        </form>
        <form action="{{ route('profile.password') }}" method="POST">
            @csrf
            <h2 class="h2">Ubah kata sandi</h2>
            <div class="field"><label for="current_password">Kata sandi sekarang</label><input class="input" type="password" id="current_password" name="current_password" autocomplete="current-password" required></div>
            <div class="field"><label for="password">Kata sandi baru</label><input class="input" type="password" id="password" name="password" autocomplete="new-password" required></div>
            <div class="field"><label for="password_confirmation">Ulangi kata sandi baru</label><input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required></div>
            <button type="submit" class="btn btn-ghost">Ubah kata sandi</button>
        </form>
    </div>
@endsection
