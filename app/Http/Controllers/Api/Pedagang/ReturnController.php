<?php

namespace App\Http\Controllers\Api\Pedagang;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pedagang\ReturnController as WebReturnController;
use App\Models\ProductReturn;
use Illuminate\Http\Request;

class ReturnController extends Controller
{
    public function index(Request $request)
    {
        $query = ProductReturn::with(['user', 'order'])
            ->whereHas('order', fn($q) => $q->where('seller_id', $request->user()->id));

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $returns = $query->latest()->paginate(10);
        $returns->getCollection()->transform(fn(ProductReturn $return) => $this->ringkas($return));

        return response()->json(['success' => true, 'data' => $returns]);
    }

    public function show(Request $request, ProductReturn $return)
    {
        if (!$this->milikPedagang($request, $return)) {
            return $this->forbidden();
        }

        return response()->json(['success' => true, 'data' => $this->detail($return)]);
    }

    public function approve(Request $request, ProductReturn $return, WebReturnController $web)
    {
        if (!$this->milikPedagang($request, $return)) {
            return $this->forbidden();
        }

        if (!$web->setujui($return)) {
            return $this->tidakValid('Permintaan return tidak dalam status menunggu');
        }

        return $this->diperbarui($return, 'Return disetujui, menunggu kurir mengambil barang');
    }

    public function reject(Request $request, ProductReturn $return, WebReturnController $web)
    {
        if (!$this->milikPedagang($request, $return)) {
            return $this->forbidden();
        }

        if ($return->status !== 'pending') {
            return $this->tidakValid('Permintaan return tidak dalam status menunggu');
        }

        $validated = $request->validate(['rejection_notes' => 'required|string|max:500']);
        $web->tolak($return, $validated['rejection_notes']);

        return $this->diperbarui($return, 'Permintaan return ditolak');
    }

    public function sendReplacement(Request $request, ProductReturn $return, WebReturnController $web)
    {
        if (!$this->milikPedagang($request, $return)) {
            return $this->forbidden();
        }

        if (!$web->kirimPengganti($return)) {
            return $this->tidakValid('Status tidak valid untuk mengirim barang pengganti');
        }

        return $this->diperbarui($return, 'Barang pengganti dikirim. Menunggu kurir mengantarkan ke pembeli.');
    }

    public function sendRefund(Request $request, ProductReturn $return, WebReturnController $web)
    {
        if (!$this->milikPedagang($request, $return)) {
            return $this->forbidden();
        }

        if ($return->status !== 'received' || $return->type !== 'refund') {
            return $this->tidakValid('Status tidak valid untuk mengirim pengembalian uang');
        }

        $validated = $request->validate([
            'refund_proof' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);
        $web->kirimRefund($return, $validated['refund_proof']);

        return $this->diperbarui($return, 'Bukti transfer dikirim. Menunggu konfirmasi pembeli.');
    }

    private function milikPedagang(Request $request, ProductReturn $return): bool
    {
        return $return->order->containsProductsOf($request->user()->id);
    }

    private function forbidden()
    {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    private function tidakValid(string $message)
    {
        return response()->json(['success' => false, 'message' => $message], 422);
    }

    private function diperbarui(ProductReturn $return, string $message)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $this->detail($return->refresh()),
        ]);
    }

    private function ringkas(ProductReturn $return): array
    {
        return [
            'id' => $return->id,
            'order_id' => $return->order_id,
            'buyer' => $return->user?->name,
            'buyer_id' => $return->user_id,
            'type' => $return->type,
            'type_label' => $return->type_label,
            'reason' => $return->reason,
            'status' => $return->status,
            'status_label' => $return->status_label,
            'created_at' => $return->created_at,
        ];
    }

    private function detail(ProductReturn $return): array
    {
        $return->load(['user', 'order.items.product', 'kurir', 'replacementKurir']);
        $order = $return->order;

        return $this->ringkas($return) + [
            'rejection_notes' => $return->rejection_notes,
            'evidence_url' => $return->evidence_url,
            'refund_proof_url' => $return->refund_proof ? asset('storage/' . $return->refund_proof) : null,
            // Pedagang mentransfer total pesanan termasuk ongkos kirim.
            'refund_amount' => (float) $order->total,
            'buyer_email' => $return->user?->email,
            'buyer_phone' => $return->user?->phone,
            'shipping_address' => $order->shipping_address,
            'kurir' => $return->kurir?->name,
            'replacement_kurir' => $return->replacementKurir?->name,
            'approved_at' => $return->approved_at,
            'picked_up_at' => $return->picked_up_at,
            'received_at' => $return->received_at,
            'replacement_delivered_at' => $return->replacement_delivered_at,
            'replacement_shipped_at' => $return->replacement_shipped_at,
            'refund_sent_at' => $return->refund_sent_at,
            'completed_at' => $return->completed_at,
            'auto_approve_deadline' => $return->status === 'pending'
                ? $return->created_at->copy()->addDays(config('pemantauan.batas_respons_return_hari'))
                : null,
            'items' => $order->items->map(fn($item) => [
                'product_name' => $item->product_name,
                'quantity' => $item->quantity,
                'price' => (float) $item->price,
                'image_url' => $item->product?->image_url,
            ])->values(),
        ];
    }
}
