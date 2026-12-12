<?php

namespace App\Http\Controllers\Pedagang;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['bulan' => 'nullable|date_format:Y-m']);

        return view('pedagang.transactions.index', $this->riwayat(auth()->id(), $request->bulan));
    }

    /** Dipakai halaman web dan API mobile. [$bulan] berformat Y-m, null = semua. */
    public function riwayat(int $sellerId, ?string $bulan): array
    {
        // Tanda "!" mengisi tanggal dengan 1, supaya bulan pendek tidak meluber.
        $month = $bulan ? Carbon::createFromFormat('!Y-m', $bulan) : null;
        $from = $month?->copy()->startOfMonth();
        $to = $month?->copy()->endOfMonth();

        $ownItems = fn($q) => $q->whereHas('product', fn($p) => $p->where('user_id', $sellerId));

        $orders = Order::with(['user', 'productReturn', 'items' => $ownItems])
            ->whereHas('items', $ownItems)
            ->paidOnce()
            ->where('status', '!=', 'cancelled')
            ->when($month, fn($q) => $q->whereBetween('paid_at', [$from, $to]))
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(15);

        $sold = OrderItem::soldBy($sellerId, $from, $to);

        return [
            'orders' => $orders,
            'jumlah' => (clone $sold)->distinct()->count('order_id'),
            'total' => $sold->sum('subtotal'),
        ];
    }
}
