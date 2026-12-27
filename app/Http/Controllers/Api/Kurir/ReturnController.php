<?php

namespace App\Http\Controllers\Api\Kurir;

use App\Http\Controllers\Controller;
use App\Models\ProductReturn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReturnController extends Controller
{
    /**
     * Daftar tugas pengembalian barang milik kurir.
     */
    public function index(Request $request): JsonResponse
    {
        $kurirId = Auth::id();

        $query = ProductReturn::with([
            'user:id,name',
            'order.items.product:id,name,image',
        ])->where(function ($q) use ($kurirId) {
            $q->where('kurir_id', $kurirId)
                ->orWhere('replacement_kurir_id', $kurirId);
        });

        if ($request->filled('status')) {
            $request->validate([
                'status' => 'in:pickup,delivering,received,replacement_shipping,replacement_delivered,refund_sent,refund_confirmed,completed',
            ]);

            $query->where('status', $request->status);
        } else {
            $query->whereIn('status', [
                'pickup',
                'delivering',
                'replacement_shipping',
            ]);
        }

        $returns = $query->latest()->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Daftar pengembalian barang berhasil dimuat.',
            'data' => $returns,
        ]);
    }

    /**
     * Detail pengembalian barang.
     */
    public function show(ProductReturn $return): JsonResponse
    {
        $kurirId = Auth::id();

        if (
            $return->kurir_id !== $kurirId &&
            $return->replacement_kurir_id !== $kurirId
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke tugas return ini.',
            ], 403);
        }

        $return->load([
            'user:id,name',
            'order.items.product:id,name,image',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Detail pengembalian barang berhasil dimuat.',
            'data' => $return,
        ]);
    }

    /**
     * Konfirmasi pengambilan barang retur dari pembeli.
     */
    public function pickup(ProductReturn $return): JsonResponse
    {
        if ($return->kurir_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda bukan kurir yang ditugaskan mengambil barang ini.',
            ], 403);
        }

        if ($return->status !== 'pickup') {
            return response()->json([
                'success' => false,
                'message' => 'Barang retur belum siap untuk dijemput.',
            ], 422);
        }

        $return->update([
            'status' => 'delivering',
            'picked_up_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Barang retur berhasil dijemput dan sedang diantar ke pedagang.',
            'data' => $return->fresh(),
        ]);
    }

    /**
     * Konfirmasi barang retur sudah diterima pedagang.
     */
    public function deliver(ProductReturn $return): JsonResponse
    {
        if ($return->kurir_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda bukan kurir yang ditugaskan mengantar barang retur.',
            ], 403);
        }

        if ($return->status !== 'delivering') {
            return response()->json([
                'success' => false,
                'message' => 'Barang retur belum dalam proses pengantaran.',
            ], 422);
        }

        $return->update([
            'status' => 'received',
            'received_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Barang retur berhasil diserahkan kepada pedagang.',
            'data' => $return->fresh(),
        ]);
    }

    /**
     * Konfirmasi pengiriman barang pengganti kepada pembeli.
     */
    public function deliverReplacement(ProductReturn $return): JsonResponse
    {
        if ($return->replacement_kurir_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda bukan kurir yang ditugaskan mengantar barang pengganti.',
            ], 403);
        }

        if ($return->status !== 'replacement_shipping') {
            return response()->json([
                'success' => false,
                'message' => 'Barang pengganti belum dalam proses pengiriman.',
            ], 422);
        }

        $return->update([
            'status' => 'replacement_delivered',
            'replacement_delivered_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Barang pengganti berhasil diantarkan kepada pembeli.',
            'data' => $return->fresh(),
        ]);
    }
}
