<?php

namespace App\Http\Controllers\Api\Kurir;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $notifications = $user->notifications()->paginate(15);

        $notifications->getCollection()->transform(
            fn (DatabaseNotification $notification) =>
                $this->tampil($notification)
        );

        return response()->json([
            'success' => true,
            'unread_count' => $user->unreadNotifications()->count(),
            'data' => $notifications,
        ]);
    }

    public function read(Request $request, string $notification)
    {
        $found = $request->user()
            ->notifications()
            ->findOrFail($notification);

        $found->markAsRead();

        return response()->json([
            'success' => true,
            'data' => $this->tampil($found),
        ]);
    }

    public function readAll(Request $request)
    {
        $request->user()
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai sudah dibaca.',
        ]);
    }

    private function tampil(DatabaseNotification $notification): array
    {
        $url = $notification->data['url'] ?? '';

        preg_match(
            '#/kurir/(deliveries|returns)/(\d+)#',
            $url,
            $match
        );

        return [
            'id' => $notification->id,
            'title' => $notification->data['judul'] ?? '',
            'message' => $notification->data['pesan'] ?? '',
            'is_read' => $notification->read_at !== null,
            'created_at' => $notification->created_at,
            'target' => $match ? [
                'type' => $match[1] === 'deliveries'
                    ? 'delivery'
                    : 'return',
                'id' => (int) $match[2],
            ] : null,
        ];
    }
}
