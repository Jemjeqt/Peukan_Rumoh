<?php

namespace App\Http\Controllers\Api\Pedagang;

use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    private const BATAS_RIWAYAT = 200;

    public function index(Request $request)
    {
        $saya = $request->user()->id;

        $semua = Message::where('sender_id', $saya)
            ->orWhere('receiver_id', $saya)
            ->latest('id')
            ->get()
            ->groupBy(fn (Message $pesan) => $pesan->sender_id === $saya ? $pesan->receiver_id : $pesan->sender_id);

        $lawan = User::whereIn('id', $semua->keys())->get()->keyBy('id');

        $percakapan = $semua->map(function ($pesan, $lawanId) use ($saya, $lawan) {
            $terakhir = $pesan->first();

            return [
                'partner' => ['id' => $lawanId, 'name' => $lawan[$lawanId]->name ?? 'Pengguna dihapus'],
                'last_message' => $this->tampil($terakhir, $saya),
                'unread_count' => $pesan->where('receiver_id', $saya)->where('is_read', false)->count(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'unread_count' => $percakapan->sum('unread_count'),
            'data' => $percakapan,
        ]);
    }

    public function show(Request $request, User $user)
    {
        $saya = $request->user()->id;
        abort_unless($request->user()->bolehMengobrolDengan($user), 403, 'Anda tidak bisa mengobrol dengan pengguna ini.');

        $sesudah = (int) $request->input('after', 0);

        $pesan = Message::conversation($saya, $user->id)
            ->where('id', '>', $sesudah)
            ->latest('id')
            ->limit(self::BATAS_RIWAYAT)
            ->get()
            ->reverse()
            ->values();

        Message::where('sender_id', $user->id)
            ->where('receiver_id', $saya)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $pesanan = Order::withCount('items')
            ->where('seller_id', $saya)
            ->where('user_id', $user->id)
            ->latest()
            ->latest('id')
            ->first();

        return response()->json([
            'success' => true,
            'partner' => ['id' => $user->id, 'name' => $user->name],
            'order' => $pesanan ? ['id' => $pesanan->id, 'status' => $pesanan->status, 'item_count' => $pesanan->items_count] : null,
            'data' => $pesan->map(fn (Message $item) => $this->tampil($item, $saya)),
        ]);
    }

    public function store(Request $request, User $user)
    {
        $saya = $request->user()->id;
        abort_unless($request->user()->bolehMengobrolDengan($user), 403, 'Anda tidak bisa mengobrol dengan pengguna ini.');

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'order_id' => [
                'nullable', 'integer',
                function (string $attribute, mixed $value, \Closure $gagal) use ($saya, $user) {
                    if (! Order::find($value)?->involves($saya, $user->id)) {
                        $gagal('Pesanan tidak melibatkan percakapan ini.');
                    }
                },
            ],
        ]);

        $pesan = Message::create([
            'sender_id' => $saya,
            'receiver_id' => $user->id,
            'order_id' => $data['order_id'] ?? null,
            'body' => $data['body'],
        ]);

        $pesan->load('sender');
        rescue(fn () => broadcast(new MessageSent($pesan))->toOthers());

        return response()->json(['success' => true, 'data' => $this->tampil($pesan, $saya)], 201);
    }

    private function tampil(Message $pesan, int $saya): array
    {
        return [
            'id' => $pesan->id,
            'body' => $pesan->body,
            'mine' => $pesan->sender_id === $saya,
            'is_read' => $pesan->is_read,
            'created_at' => $pesan->created_at,
        ];
    }
}
