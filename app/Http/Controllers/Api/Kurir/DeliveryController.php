<?php

namespace App\Http\Controllers\Api\Kurir;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DeliveryController extends Controller
{
    /**
     * Daftar pengiriman aktif.
     */
    public function index(Request $request): JsonResponse
    {
        $kurirId = Auth::id();

        $query = Order::with([
            'user:id,name',
            'items.product:id,name,image',
        ])->where('kurir_id', $kurirId);

        if ($request->filled('status')) {
            $request->validate([
                'status' => 'in:ready_pickup,shipped',
            ]);

            $query->where('status', $request->status);
        } else {
            $query->whereIn('status', [
                'ready_pickup',
                'shipped',
            ]);
        }

        $deliveries = $query->latest()->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Daftar pengiriman berhasil dimuat.',
            'data' => $deliveries,
        ]);
    }

    /**
     * Riwayat pengiriman.
     */
    public function history(): JsonResponse
    {
        $deliveries = Order::with([
            'user:id,name',
            'items.product:id,name,image',
        ])
            ->where('kurir_id', Auth::id())
            ->where('status', 'completed')
            ->latest('delivered_at')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Riwayat pengiriman berhasil dimuat.',
            'data' => $deliveries,
        ]);
    }

    /**
     * Detail pengiriman.
     */
    public function show(Order $order): JsonResponse
    {
        if ($order->kurir_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke pengiriman ini.',
            ], 403);
        }

        $order->load([
            'user:id,name',
            'items.product:id,name,image',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Detail pengiriman berhasil dimuat.',
            'data' => $order,
        ]);
    }

    /**
     * Konfirmasi pengambilan pesanan.
     */
    public function pickup(Order $order): JsonResponse
    {
        if ($order->kurir_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke pengiriman ini.',
            ], 403);
        }

        if ($order->status !== 'ready_pickup') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan belum siap untuk dijemput.',
            ], 422);
        }

        $order->update([
            'status' => 'shipped',
            'picked_up_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dijemput dan sedang diantar.',
            'data' => $order->fresh(),
        ]);
    }

    /**
     * Konfirmasi pesanan telah diantar.
     */
    public function deliver(Order $order): JsonResponse
    {
        if ($order->kurir_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke pengiriman ini.',
            ], 403);
        }

        if ($order->status !== 'shipped') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan belum dalam status pengiriman.',
            ], 422);
        }

        $order->update([
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengiriman berhasil diselesaikan. Menunggu konfirmasi pembeli.',
            'data' => $order->fresh(),
        ]);
    }
}
