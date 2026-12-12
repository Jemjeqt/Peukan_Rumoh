@extends('layouts.dashboard')

@section('title', 'Notifikasi')
@section('page_title', 'Notifikasi')
@section('page_subtitle', auth()->user()->isPedagang() ? 'Pesanan baru untuk tokomu.' : 'Tugas baru untukmu.')
@section('header_actions')
    @if (auth()->user()->unreadNotifications()->exists())
        <form action="{{ route('notifications.read-all') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-ghost">Tandai semua dibaca</button>
        </form>
    @endif
@endsection

@section('content')
    <div class="gap"></div>
    @forelse ($notifications as $notification)
        <a href="{{ route('notifications.open', $notification->id) }}" @class(['row', 'on' => $notification->unread()])>
            <div class="t">
                <b>{{ $notification->data['judul'] }}</b>
                <span>{{ $notification->data['pesan'] }} {{ $notification->created_at->diffForHumans() }}</span>
            </div>
            @if ($notification->unread())
                <span class="chip warn">Baru</span>
            @endif
        </a>
    @empty
        <x-kosong ikon="lonceng" judul="Belum ada notifikasi">
            Kabar baru tampil di sini.
        </x-kosong>
    @endforelse
    {{ $notifications->links('partials.pagination') }}
@endsection
