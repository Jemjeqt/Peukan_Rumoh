<?php

namespace App\Http\Controllers\Api\Kurir;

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

        $terakhirPerLawan = Message::where(
            fn ($query) => $query
                ->where('sender_id', $saya)
                ->orWhere('receiver_id', $saya)
        )
            ->selectRaw(
                'MAX(id) as id, CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END as lawan_id',
                [$saya]
            )
            ->groupBy('lawan_id')
            ->orderByDesc('id')
            ->get();

        $terakhir = Message::whereIn(
            'id',
            $terakhirPerLawan->pluck('id')
        )->get()->keyBy('id');

        $belumDibaca = Message::where('receiver_id', $saya)
            ->where('is_read', false)
            ->selectRaw('sender_id, COUNT(*) as total')
            ->groupBy('sender_id')
            ->pluck('total', 'sender_id');

        $lawan = User::whereIn(
            'id',
            $terakhirPerLawan->pluck('lawan_id')
        )->get()->keyBy('id');

        $percakapan = $terakhirPerLawan->map(fn ($baris) => [
            'partner' => [
                'id' => (int) $baris->lawan_id,
                'name' => $lawan[$baris->lawan_id]->name ?? 'Pengguna dihapus',
            ],
            'last_message' => $this->tampil(
                $terakhir[$baris->id],
                $saya
            ),
            'unread_count' => (int) (
                $belumDibaca[$baris->lawan_id] ?? 0
            ),
        ])->values();

        return response()->json([
            'success' => true,
            'unread_count' => $percakapan->sum('unread_count'),
            'data' => $percakapan,
        ]);
    }

    public function show(Request $request, User $user)
    {
        $saya = $request->user()->id;

        abort_unless(
            $request->user()->bolehMengobrolDengan($user),
            403,
            'Anda tidak bisa mengobrol dengan pengguna ini.'
        );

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
            ->where(function ($query) use ($saya) {
                $query->where('user_id', $saya)
                    ->orWhere('seller_id', $saya)
                    ->orWhere('kurir_id', $saya)
                    ->orWhereHas('productReturn', fn ($return) => $return
                        ->where('kurir_id', $saya)
                        ->orWhere('replacement_kurir_id', $saya));
            })
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhere('seller_id', $user->id)
                    ->orWhere('kurir_id', $user->id)
                    ->orWhereHas('productReturn', fn ($return) => $return
                        ->where('kurir_id', $user->id)
                        ->orWhere('replacement_kurir_id', $user->id));
            })
            ->latest('id')
            ->first();

        return response()->json([
            'success' => true,
            'partner' => [
                'id' => $user->id,
                'name' => $user->name,
            ],
            'order' => $pesanan ? [
                'id' => $pesanan->id,
                'status' => $pesanan->status,
                'item_count' => $pesanan->items_count,
            ] : null,
            'data' => $pesan->map(
                fn (Message $item) => $this->tampil($item, $saya)
            ),
        ]);
    }

    public function store(Request $request, User $user)
    {
        $saya = $request->user()->id;

        abort_unless(
            $request->user()->bolehMengobrolDengan($user),
            403,
            'Anda tidak bisa mengobrol dengan pengguna ini.'
        );

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'order_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, \Closure $gagal) use ($saya, $user) {
                    $order = Order::find($value);

                    $terlibat = $order && (
                        in_array($saya, [
                            $order->user_id,
                            $order->seller_id,
                            $order->kurir_id,
                        ]) &&
                        in_array($user->id, [
                            $order->user_id,
                            $order->seller_id,
                            $order->kurir_id,
                        ])
                    );

                    if (! $terlibat) {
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

        rescue(
            fn () => broadcast(new MessageSent($pesan))->toOthers()
        );

        return response()->json([
            'success' => true,
            'data' => $this->tampil($pesan, $saya),
        ], 201);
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
