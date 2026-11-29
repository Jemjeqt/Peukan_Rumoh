<?php

namespace App\Http\Controllers\Kurir;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        $query = Order::with(['user', 'items.product'])
            ->where('kurir_id', $user->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            // Default: show active deliveries
            $query->whereIn('status', ['ready_pickup', 'shipped']);
        }

        $orders = $query->latest()->paginate(10);

        return view('kurir.deliveries.index', compact('orders'));
    }

    public function show(Order $order)
    {
        // Pastikan kurir yang ditugaskan untuk order ini
        if ($order->kurir_id !== auth()->id()) {
            abort(403, 'Akses ditolak. Order ini bukan tugas Anda.');
        }

        $order->load(['user', 'items.product']);

        return view('kurir.deliveries.show', compact('order'));
    }

    public function pickup(Order $order)
    {
        // Pastikan kurir yang ditugaskan untuk order ini
        if ($order->kurir_id !== auth()->id()) {
            abort(403, 'Akses ditolak. Order ini bukan tugas Anda.');
        }

        if ($order->status !== 'ready_pickup') {
            return back()->with('error', 'Pesanan tidak dapat diambil');
        }

        $order->update([
            'status' => 'shipped',
            'picked_up_at' => now(),
        ]);

        return back()->with('success', 'Pesanan berhasil diambil');
    }

    public function deliver(Order $order)
    {
        // Pastikan kurir yang ditugaskan untuk order ini
        if ($order->kurir_id !== auth()->id()) {
            abort(403, 'Akses ditolak. Order ini bukan tugas Anda.');
        }

        if ($order->status !== 'shipped') {
            return back()->with('error', 'Pesanan tidak dapat diselesaikan');
        }

        $order->update([
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);

        return back()->with('success', 'Pesanan diantar, menunggu konfirmasi pembeli');
    }

    public function history(Request $request)
    {
        $user = auth()->user();

        // Completed deliveries
        $orders = Order::with(['user', 'items.product'])
            ->where('kurir_id', $user->id)
            ->where('status', 'completed')
            ->latest('delivered_at')
            ->paginate(10);

        // Completed returns (pickup return OR replacement delivery)
        $returns = \App\Models\ProductReturn::with(['order.user', 'order.items.product'])
            ->where(function($q) use ($user) {
                $q->where('kurir_id', $user->id)
                  ->whereIn('status', ['received', 'replacement_shipping', 'refund_sent', 'completed']); // BUG-06 fix: 'replacement_sent' → 'replacement_shipping'
            })
            ->orWhere(function($q) use ($user) {
                $q->where('replacement_kurir_id', $user->id)
                  ->whereIn('status', ['replacement_delivered', 'completed']);
            })
            ->latest()
            ->get();

        return view('kurir.deliveries.history', compact('orders', 'returns'));
    }
}
