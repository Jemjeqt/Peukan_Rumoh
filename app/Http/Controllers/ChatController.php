<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    /**
     * Inbox — list of unique conversation partners with last message.
     */
    public function inbox()
    {
        return view('chat.index', ['conversations' => $this->conversations()]);
    }

    /** Daftar lawan bicara beserta pesan terakhir dan jumlah belum dibaca. */
    private function conversations()
    {
        $me = Auth::id();

        // Get all unique user IDs this user has exchanged messages with
        $partnerIds = Message::where('sender_id', $me)
            ->orWhere('receiver_id', $me)
            ->selectRaw('CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END AS partner_id', [$me])
            ->pluck('partner_id')
            ->unique()
            ->values();

        $conversations = $partnerIds->map(function ($partnerId) use ($me) {
            $partner = User::find($partnerId);
            if (! $partner) {
                return null;
            }

            $lastMessage = Message::conversation($me, $partnerId)
                ->latest()
                ->first();

            $unreadCount = Message::where('sender_id', $partnerId)
                ->where('receiver_id', $me)
                ->where('is_read', false)
                ->count();

            return (object) [
                'partner'      => $partner,
                'lastMessage'  => $lastMessage,
                'unreadCount'  => $unreadCount,
            ];
        })->filter()->sortByDesc(function ($conv) {
            return $conv->lastMessage ? $conv->lastMessage->created_at : now()->subYears(10);
        })->values();

        return $conversations;
    }

    /**
     * Show conversation with a specific user.
     */
    public function show(User $user, Request $request)
    {
        abort_if(Auth::id() === $user->id, 403);

        $me = Auth::id();

        // Allow clearing session context via ?clear_ctx=1
        if ($request->boolean('clear_ctx')) {
            $sessionKey    = 'chat_ctx_' . $me . '_' . $user->id;
            $orderKey      = 'chat_order_ctx_' . $me . '_' . $user->id;
            $dismissedKey  = 'chat_ctx_dismissed_' . $me . '_' . $user->id;
            session()->forget([$sessionKey, $orderKey]);
            session([$dismissedKey => true]);
            return redirect()->route('chat.show', $user);
        }

        // Mark all incoming messages from this partner as read
        Message::where('sender_id', $user->id)
            ->where('receiver_id', $me)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messages = Message::conversation($me, $user->id)
            ->with('sender')
            ->oldest()
            ->get();

        // Optional product context:
        // 1. from query string (?product_id=X) when coming from product page → store in session
        // 2. from session (persists across subsequent visits from inbox)
        // 3. fallback: first message in this conversation that has a product_id
        $sessionKey   = 'chat_ctx_' . $me . '_' . $user->id;
        $dismissedKey = 'chat_ctx_dismissed_' . $me . '_' . $user->id;
        $product      = null;

        if ($request->filled('product_id')) {
            $product = Product::find((int) $request->input('product_id'));
            if ($product) {
                session([$sessionKey => $product->id]);
                session()->forget($dismissedKey); // explicit context = undo dismiss
            }
        }

        if (! $product && session()->has($sessionKey)) {
            $product = Product::find(session($sessionKey));
        }

        // Only auto-detect from messages if user has NOT dismissed the context
        if (! $product && ! session()->has($dismissedKey)) {
            $firstWithProduct = Message::conversation($me, $user->id)
                ->whereNotNull('product_id')
                ->oldest()
                ->first();
            if ($firstWithProduct) {
                $product = Product::find($firstWithProduct->product_id);
                if ($product) {
                    session([$sessionKey => $product->id]);
                }
            }
        }

        return view('chat.show', [
            'conversations' => $this->conversations(),
            'partner'      => $user,
            'messages'     => $messages,
            'product'      => $product,
            'relatedOrder' => $this->findRelatedOrder($me, $user->id, $request),
        ]);
    }

    /**
     * Send a message to a user.
     */
    public function send(Request $request, User $user)
    {
        abort_if(Auth::id() === $user->id, 403);

        $me = Auth::id();

        $request->validate([
            'body'       => ['required', 'string', 'max:2000'],
            // SEC-04: konteks pesanan hanya boleh dipakai dua pihak yang terlibat di pesanan itu
            'order_id'   => [
                'nullable', 'integer',
                function (string $attribute, mixed $value, \Closure $fail) use ($me, $user) {
                    if (!Order::find($value)?->involves($me, $user->id)) {
                        $fail('Pesanan tidak melibatkan percakapan ini.');
                    }
                },
            ],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
        ]);

        $message = Message::create([
            'sender_id'   => $me,
            'receiver_id' => $user->id,
            'order_id'    => $request->input('order_id'),
            'product_id'  => $request->input('product_id'),
            'body'        => $request->input('body'),
        ]);

        $message->load('sender');

        // Pesan sudah tersimpan; server WebSocket yang mati tidak boleh menggagalkan pengiriman.
        rescue(function () use ($message) {
            broadcast(new MessageSent($message))->toOthers();
        });

        return response()->json([
            'id'         => $message->id,
            'body'       => $message->body,
            'sender_id'  => $message->sender_id,
            'created_at' => $message->created_at->toISOString(),
            'mine'       => true,
        ]);
    }

    /**
     * Return messages in a conversation after a given ID (for polling fallback).
     */
    public function getMessages(Request $request, User $user)
    {
        abort_if(Auth::id() === $user->id, 403);

        $me    = Auth::id();
        $after = (int) $request->input('after', 0);

        $messages = Message::conversation($me, $user->id)
            ->with('sender')
            ->where('id', '>', $after)
            ->oldest()
            ->get()
            ->map(fn($msg) => [
                'id'         => $msg->id,
                'body'       => $msg->body,
                'sender_id'  => $msg->sender_id,
                'receiver_id' => $msg->receiver_id,
                'created_at' => $msg->created_at->toISOString(),
                'mine'       => $msg->sender_id === $me,
            ]);

        // Mark incoming messages as read
        Message::where('sender_id', $user->id)
            ->where('receiver_id', $me)
            ->where('is_read', false)
            ->where('id', '>', $after)
            ->update(['is_read' => true]);

        return response()->json(['messages' => $messages]);
    }

    /**
     * Return unread message count for the current user (used for navbar badge).
     */
    public function unreadCount()
    {
        $count = Message::where('receiver_id', Auth::id())
            ->where('is_read', false)
            ->count();

        return response()->json(['count' => $count]);
    }

    /**
     * Find the most recent order between two chat participants.
     * Priority: ?order_id= query param, then session, then auto-detect.
     */
    private function findRelatedOrder(int $me, int $partnerId, Request $request): ?Order
    {
        $sessionKey   = 'chat_order_ctx_' . $me . '_' . $partnerId;
        $dismissedKey = 'chat_ctx_dismissed_' . $me . '_' . $partnerId;

        if ($request->filled('order_id')) {
            $order = Order::with('items')->find((int) $request->input('order_id'));
            if ($order?->involves($me, $partnerId)) {
                session([$sessionKey => $order->id]);
                session()->forget($dismissedKey); // explicit order context = undo dismiss
                return $order;
            }
        }

        if (session()->has($sessionKey)) {
            $order = Order::with('items')->find(session($sessionKey));
            if ($order?->involves($me, $partnerId)) return $order;
        }

        // Only auto-detect if user has NOT dismissed the context
        if (session()->has($dismissedKey)) {
            return null;
        }

        // Auto-detect: find latest order where one user is buyer and the other is seller
        $order = Order::with('items')
            ->where(function ($q) use ($me, $partnerId) {
                $q->where('user_id', $me)
                    ->whereHas('items.product', fn($q2) => $q2->where('user_id', $partnerId));
            })
            ->orWhere(function ($q) use ($me, $partnerId) {
                $q->where('user_id', $partnerId)
                    ->whereHas('items.product', fn($q2) => $q2->where('user_id', $me));
            })
            ->latest()
            ->first();

        if ($order) {
            session([$sessionKey => $order->id]);
        }

        return $order;
    }
}
