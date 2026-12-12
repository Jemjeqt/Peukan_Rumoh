<?php

namespace App\Http\Controllers\Api\Pedagang;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pedagang\TransactionController as WebTransactionController;
use App\Models\Order;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request, WebTransactionController $web)
    {
        $request->validate(['bulan' => 'nullable|date_format:Y-m']);

        $riwayat = $web->riwayat($request->user()->id, $request->bulan);

        $riwayat['orders']->getCollection()->loadMissing('items.product');
        $riwayat['orders']->getCollection()->transform(function (Order $order) {
            $refunded = $order->productReturn?->type === 'refund'
                && $order->productReturn->status === 'completed';

            return [
                'id' => $order->id,
                'buyer' => $order->user?->name,
                'status' => $order->status,
                'paid_at' => $order->paid_at,
                'amount' => (float) $order->items->sum('subtotal'),
                'refunded' => $refunded,
                'items' => $order->items->map(fn($item) => [
                    'product_name' => $item->product_name,
                    'quantity' => $item->quantity,
                    'image_url' => $item->product?->image_url,
                ])->values(),
            ];
        });

        return response()->json([
            'success' => true,
            'count' => $riwayat['jumlah'],
            'total' => (float) $riwayat['total'],
            'data' => $riwayat['orders'],
        ]);
    }
}
