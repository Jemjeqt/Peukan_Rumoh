<?php

namespace App\Http\Controllers\Pedagang;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Pemantau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        // Get orders that contain this pedagang's products
        $orderIds = DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->where('products.user_id', $user->id)
            ->pluck('order_items.order_id')
            ->unique();

        $query = Order::with(['user', 'items.product'])
            ->whereIn('id', $orderIds);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->latest()->paginate(10);

        return view('pedagang.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        abort_unless($order->containsProductsOf(auth()->id()), 403);

        $order->load(['user', 'items.product']);

        return view('pedagang.orders.show', compact('order'));
    }

    public function process(Order $order)
    {
        abort_unless($order->containsProductsOf(auth()->id()), 403);

        if ($order->status !== 'paid') {
            return back()->with('error', 'Pesanan tidak dapat diproses');
        }

        $order->update(['status' => 'processing']);

        return back()->with('success', 'Pesanan sedang diproses');
    }

    public function readyPickup(Request $request, Order $order)
    {
        abort_unless($order->containsProductsOf(auth()->id()), 403);

        if (!in_array($order->status, ['paid', 'processing'])) {
            return back()->with('error', 'Status pesanan tidak valid');
        }

        $order->update([
            'status' => 'ready_pickup',
            'kurir_id' => Pemantau::pickKurir()?->id,
            'kurir_assigned_at' => now(),
        ]);

        return back()->with('success', 'Pesanan siap diambil kurir');
    }
}
