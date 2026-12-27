<?php

namespace App\Http\Controllers\Api\Kurir;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductReturn;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $user = \Illuminate\Support\Facades\Auth::user();

        $stats = [
            'pending_pickup' => Order::where('kurir_id', $user->id)
                ->where('status', 'ready_pickup')
                ->count(),

            'in_delivery' => Order::where('kurir_id', $user->id)
                ->where('status', 'shipped')
                ->count(),

            'completed_today' => Order::where('kurir_id', $user->id)
                ->where('status', 'completed')
                ->whereDate('delivered_at', today())
                ->count(),

            'total_completed' => Order::where('kurir_id', $user->id)
                ->where('status', 'completed')
                ->count(),

            'total_deliveries' => Order::where('kurir_id', $user->id)
                ->count(),

            'total_earnings' => Order::where('kurir_id', $user->id)
                ->where('status', 'completed')
                ->sum('shipping_cost') ?: 0,

            'earnings_today' => Order::where('kurir_id', $user->id)
                ->where('status', 'completed')
                ->whereDate('delivered_at', today())
                ->sum('shipping_cost') ?: 0,

            'returns' => ProductReturn::where('kurir_id', $user->id)
                ->whereIn('status', ['pickup', 'delivering'])
                ->count()
                + ProductReturn::where('replacement_kurir_id', $user->id)
                    ->where('status', 'replacement_shipping')
                    ->count(),
        ];

        $pendingPickups = Order::with([
            'user:id,name',
            'items.product:id,name,image',
        ])
            ->where('kurir_id', $user->id)
            ->where('status', 'ready_pickup')
            ->latest()
            ->limit(5)
            ->get();

        $inDelivery = Order::with([
            'user:id,name',
            'items.product:id,name,image',
        ])
            ->where('kurir_id', $user->id)
            ->where('status', 'shipped')
            ->latest()
            ->limit(5)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Dashboard kurir berhasil dimuat.',
            'stats' => $stats,
            'pending_pickups' => $pendingPickups,
            'in_delivery' => $inDelivery,
        ]);
    }
}
