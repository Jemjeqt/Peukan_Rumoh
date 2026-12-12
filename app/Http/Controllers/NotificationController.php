<?php

namespace App\Http\Controllers;

class NotificationController extends Controller
{
    public function index()
    {
        abort_if(auth()->user()->isPembeli(), 403);

        return view('notifications.index', [
            'notifications' => auth()->user()->notifications()->paginate(15),
        ]);
    }

    public function unread()
    {
        $unread = auth()->user()->unreadNotifications();

        return response()->json([
            'count' => $unread->count(),
            'latest' => $unread->first()?->data['pesan'],
        ]);
    }

    public function open(string $notification)
    {
        // Dicari lewat relasi pemilik, jadi notifikasi orang lain menghasilkan 404.
        $found = auth()->user()->notifications()->findOrFail($notification);
        $found->markAsRead();

        return redirect($found->data['url']);
    }

    public function readAll()
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca');
    }
}
