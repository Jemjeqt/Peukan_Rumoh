<?php

namespace App\Http\Controllers\Pedagang;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Pemantau;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        $query = Order::with(['user', 'items.product'])
            ->where('seller_id', $user->id)
            ->paidOnce();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->latest()->paginate(10);

        return view('pedagang.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $this->authorizeSeller($order);

        $order->load(['user', 'items.product']);

        return view('pedagang.orders.show', compact('order'));
    }

    public function process(Order $order)
    {
        $this->authorizeSeller($order);

        if (!$this->mulaiProses($order)) {
            return back()->with('error', 'Pesanan tidak dapat diproses');
        }

        return back()->with('success', 'Pesanan sedang diproses');
    }

    /** Dipakai halaman web dan API mobile. false = status bukan paid. */
    public function mulaiProses(Order $order): bool
    {
        return $this->transition($order, ['paid'], fn() => ['status' => 'processing', 'processed_at' => now()]);
    }

    /** Kurir dipilih sistem. false = status bukan paid atau processing. */
    public function siapDiambil(Order $order): bool
    {
        return $this->transition($order, ['paid', 'processing'], fn() => [
            'status' => 'ready_pickup',
            'kurir_id' => Pemantau::pickKurir()?->id,
            'kurir_assigned_at' => now(),
        ]);
    }

    public function readyPickup(Request $request, Order $order)
    {
        $this->authorizeSeller($order);

        if (!$this->siapDiambil($order)) {
            return back()->with('error', 'Status pesanan tidak valid');
        }

        return back()->with('success', 'Pesanan siap diambil kurir');
    }

    private function authorizeSeller(Order $order): void
    {
        abort_unless($order->wasPaid() && $order->containsProductsOf(auth()->id()), 403);
    }

    /** Memeriksa ulang status di bawah kunci baris, supaya tidak menimpa pembatalan otomatis. */
    private function transition(Order $order, array $from, Closure $attributes): bool
    {
        return DB::transaction(function () use ($order, $from, $attributes) {
            $locked = Order::lockForUpdate()->find($order->id);

            return in_array($locked->status, $from) && $locked->update($attributes());
        });
    }
}
