<?php

namespace App\Http\Controllers\Api\Pedagang;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pedagang\OrderController as WebOrderController;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['user', 'items.product'])
            ->where('seller_id', $request->user()->id)
            ->paidOnce();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->latest()->paginate(10);
        $orders->getCollection()->transform(fn(Order $order) => $this->ringkas($order));

        return response()->json(['success' => true, 'data' => $orders]);
    }

    public function show(Request $request, Order $order)
    {
        if (!$this->milikPedagang($request, $order)) {
            return $this->forbidden();
        }

        $order->load(['user', 'kurir', 'items.product']);

        return response()->json(['success' => true, 'data' => $this->detail($order)]);
    }

    public function process(Request $request, Order $order, WebOrderController $web)
    {
        if (!$this->milikPedagang($request, $order)) {
            return $this->forbidden();
        }

        if (!$web->mulaiProses($order)) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak dapat diproses'], 422);
        }

        return $this->diperbarui($order, 'Pesanan sedang diproses');
    }

    public function readyPickup(Request $request, Order $order, WebOrderController $web)
    {
        if (!$this->milikPedagang($request, $order)) {
            return $this->forbidden();
        }

        if (!$web->siapDiambil($order)) {
            return response()->json(['success' => false, 'message' => 'Status pesanan tidak valid'], 422);
        }

        return $this->diperbarui($order, 'Pesanan siap diambil kurir');
    }

    private function milikPedagang(Request $request, Order $order): bool
    {
        return $order->wasPaid() && $order->containsProductsOf($request->user()->id);
    }

    private function forbidden()
    {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    private function diperbarui(Order $order, string $message)
    {
        $order->refresh()->load(['user', 'kurir', 'items.product']);

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $this->detail($order),
        ]);
    }

    private function ringkas(Order $order): array
    {
        return [
            'id' => $order->id,
            'buyer' => $order->user?->name,
            'buyer_id' => $order->user_id,
            'status' => $order->status,
            'total' => (float) $order->total,
            'item_count' => $order->items->count(),
            'image_url' => $order->items->first()?->product?->image_url,
            'paid_at' => $order->paid_at,
            'created_at' => $order->created_at,
        ];
    }

    private function detail(Order $order): array
    {
        $subtotal = (float) $order->items->sum('subtotal');

        return $this->ringkas($order) + [
            'phone' => $order->phone,
            'shipping_address' => $order->shipping_address,
            'notes' => $order->notes,
            'cancel_reason' => $order->cancel_reason,
            'subtotal' => $subtotal,
            'shipping_cost' => (float) $order->shipping_cost,
            'payment_method' => $order->payment_method,
            'processed_at' => $order->processed_at,
            'kurir_assigned_at' => $order->kurir_assigned_at,
            'kurir' => $order->kurir?->only(['id', 'name', 'phone']),
            'picked_up_at' => $order->picked_up_at,
            'delivered_at' => $order->delivered_at,
            'process_deadline' => $order->status === 'paid'
                ? $order->paid_at->copy()->addHours(config('pemantauan.batas_proses_jam'))
                : null,
            'ready_deadline' => $order->status === 'processing' && $order->processed_at
                ? $order->processed_at->copy()->addHours(config('pemantauan.batas_siap_jam'))
                : null,
            'items' => $order->items->map(fn($item) => [
                'product_name' => $item->product_name,
                'quantity' => $item->quantity,
                'price' => (float) $item->price,
                'subtotal' => (float) $item->subtotal,
                'image_url' => $item->product?->image_url,
            ])->values(),
        ];
    }
}
