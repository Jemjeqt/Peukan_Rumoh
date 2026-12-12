<?php

namespace App\Http\Controllers\Pedagang;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;

class DashboardController extends Controller
{
    public function index()
    {
        return view('pedagang.dashboard', $this->ringkasan(auth()->user()));
    }

    /** Data dashboard, dipakai halaman web dan API mobile. */
    public function ringkasan(User $user): array
    {
        $productIds = Product::where('user_id', $user->id)->pluck('id');

        $revenue = $this->revenue($user->id);

        // Daily revenue for last 7 days
        $dailyRevenue = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $dailyRevenue[] = [
                'date' => $date->translatedFormat('d M'),
                'amount' => (float) OrderItem::soldBy($user->id, $date->copy()->startOfDay(), $date->copy()->endOfDay())->sum('subtotal'),
            ];
        }

        // Monthly revenue for last 6 months
        $monthlyRevenue = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonthsNoOverflow($i);
            $monthlyRevenue[] = [
                'month' => $date->translatedFormat('M Y'),
                'amount' => (float) OrderItem::soldBy($user->id, $date->copy()->startOfMonth(), $date->copy()->endOfMonth())->sum('subtotal'),
            ];
        }

        // Product stats
        $stats = [
            'total_products' => Product::where('user_id', $user->id)->count(),
            'active_products' => Product::where('user_id', $user->id)->where('is_active', true)->count(),
            'low_stock' => Product::where('user_id', $user->id)->where('stock', '<=', 5)->where('stock', '>', 0)->count(),
            'out_of_stock' => Product::where('user_id', $user->id)->where('stock', 0)->count(),
        ];

        // Order stats
        $orderIds = DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->where('products.user_id', $user->id)
            ->pluck('order_items.order_id')
            ->unique();

        $stats['total_orders'] = Order::whereIn('id', $orderIds)->sale()->count();
        $stats['pending_orders'] = Order::whereIn('id', $orderIds)->whereIn('status', ['paid', 'processing'])->count();

        // Recent orders
        $recentOrders = Order::with(['user', 'items.product'])
            ->whereIn('id', $orderIds)
            ->paidOnce()
            ->latest()
            ->limit(5)
            ->get();

        // Top selling products
        $topProducts = OrderItem::select('product_id', DB::raw('SUM(quantity) as total_sold'), DB::raw('SUM(subtotal) as total_revenue'))
            ->soldBy($user->id)
            ->groupBy('product_id')
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->with('product')
            ->get();

        // Low stock products
        $lowStockProducts = Product::where('user_id', $user->id)
            ->where('stock', '<=', 5)
            ->where('stock', '>', 0)
            ->limit(5)
            ->get();

        // Yang menunggu tindakan pedagang
        $tugasQuery = Order::with(['user', 'items.product'])
            ->whereIn('id', $orderIds)
            ->whereIn('status', ['paid', 'processing']);
        $returnQuery = ProductReturn::with(['user', 'order.items.product'])
            ->whereIn('order_id', $orderIds)
            ->whereIn('status', ['pending', 'received']);

        $jumlahTugas = $tugasQuery->count() + $returnQuery->count();
        $tugas = $tugasQuery->oldest()->limit(5)->get();
        $returnTugas = $returnQuery->oldest()->limit(5)->get();

        return compact(
            'stats', 'revenue', 'dailyRevenue', 'monthlyRevenue',
            'recentOrders', 'topProducts', 'lowStockProducts', 'tugas', 'returnTugas', 'jumlahTugas'
        );
    }

    /**
     * Export laporan penjualan bulanan sebagai PDF
     */
    public function exportReport()
    {
        $user = auth()->user();
        $currentMonth = now()->translatedFormat('F Y');
        $storeName = $user->store_name ?? $user->name;
        $productIds = Product::where('user_id', $user->id)->pluck('id');

        $revenue = $this->revenue($user->id);

        // Stats
        $stats = [
            'total_products' => Product::where('user_id', $user->id)->count(),
            'active_products' => Product::where('user_id', $user->id)->where('is_active', true)->count(),
            'low_stock' => Product::where('user_id', $user->id)->where('stock', '<=', 5)->where('stock', '>', 0)->count(),
            'out_of_stock' => Product::where('user_id', $user->id)->where('stock', 0)->count(),
            'total_orders' => Order::whereHas('items', fn($q) => $q->whereIn('product_id', $productIds))->sale()->count(),
        ];

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        // Top products
        $topProducts = OrderItem::select('product_id', DB::raw('SUM(quantity) as total_sold'), DB::raw('SUM(subtotal) as total_revenue'))
            ->soldBy($user->id, $monthStart, $monthEnd)
            ->groupBy('product_id')
            ->orderByDesc('total_revenue')
            ->limit(10)
            ->with('product')
            ->get();

        // Daily revenue
        $dailyRevenue = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $dailyRevenue[] = ['date' => $date->translatedFormat('d F Y')]
                + $this->salesSummary($user->id, $date->copy()->startOfDay(), $date->copy()->endOfDay());
        }

        // Monthly revenue
        $monthlyRevenue = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonthsNoOverflow($i);
            $monthlyRevenue[] = ['month' => $date->translatedFormat('F Y')]
                + $this->salesSummary($user->id, $date->copy()->startOfMonth(), $date->copy()->endOfMonth());
        }

        // Products list
        $products = Product::where('user_id', $user->id)->orderBy('name')->get();

        // Order items
        $orderItems = OrderItem::with(['order.user', 'product'])
            ->soldBy($user->id, $monthStart, $monthEnd)
            ->latest()
            ->get();

        $pdf = Pdf::loadView('pedagang.reports.sales', compact(
            'currentMonth',
            'storeName',
            'revenue',
            'stats',
            'topProducts',
            'dailyRevenue',
            'monthlyRevenue',
            'products',
            'orderItems'
        ));

        $pdf->setPaper('a4', 'portrait');
        
        $filename = 'laporan_penjualan_' . Str::slug($storeName, '_') . '_' . now()->format('Y-m') . '.pdf';
        return $pdf->download($filename)
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }

    private function revenue(int $sellerId): array
    {
        $sum = fn($from = null, $to = null) => (float) OrderItem::soldBy($sellerId, $from, $to)->sum('subtotal');

        return [
            'total' => $sum(),
            'today' => $sum(now()->startOfDay(), now()->endOfDay()),
            'this_week' => $sum(now()->startOfWeek(), now()->endOfWeek()),
            'this_month' => $sum(now()->startOfMonth(), now()->endOfMonth()),
            'this_year' => $sum(now()->startOfYear(), now()->endOfYear()),
        ];
    }

    /** `count` adalah jumlah pesanan, bukan baris barang. */
    private function salesSummary(int $sellerId, $from, $to): array
    {
        $items = OrderItem::soldBy($sellerId, $from, $to);

        return [
            'count' => (clone $items)->distinct()->count('order_id'),
            'amount' => (float) $items->sum('subtotal'),
        ];
    }
}
