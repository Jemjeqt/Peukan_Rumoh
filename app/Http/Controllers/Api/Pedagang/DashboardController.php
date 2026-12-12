<?php

namespace App\Http\Controllers\Api\Pedagang;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pedagang\DashboardController as WebDashboardController;
use App\Models\ProductReturn;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, WebDashboardController $dashboard)
    {
        $data = $dashboard->ringkasan($request->user());

        return response()->json([
            'success' => true,
            'data' => [
                'revenue' => $data['revenue'],
                'daily_revenue' => $data['dailyRevenue'],
                'monthly_revenue' => $data['monthlyRevenue'],
                'stats' => $data['stats'],
                'suspended_until' => $request->user()->isSuspended() ? $request->user()->suspended_until : null,
                'pending_tasks' => $data['jumlahTugas'],
                'pending_returns' => ProductReturn::whereIn('status', ['pending', 'received'])
                    ->whereHas('order', fn ($query) => $query->where('seller_id', $request->user()->id))
                    ->count(),
                'recent_orders' => $data['recentOrders']->map(fn($order) => [
                    'id' => $order->id,
                    'buyer' => $order->user?->name,
                    'status' => $order->status,
                    'total' => (float) $order->total,
                    'item_count' => $order->items->count(),
                    'image_url' => $order->items->first()?->product?->image_url,
                    'created_at' => $order->created_at,
                ])->values(),
                'top_products' => $data['topProducts']->map(fn($row) => [
                    'product_id' => $row->product_id,
                    'name' => $row->product?->name,
                    'image_url' => $row->product?->image_url,
                    'total_sold' => (int) $row->total_sold,
                    'total_revenue' => (float) $row->total_revenue,
                ])->values(),
                'low_stock_products' => $data['lowStockProducts']->map(fn($product) => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'stock' => $product->stock,
                    'image_url' => $product->image_url,
                ])->values(),
            ],
        ]);
    }
}
