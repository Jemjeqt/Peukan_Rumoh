<?php

namespace App\Http\Controllers\Pembeli;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    /**
     * Show checkout form.
     */
    public function index()
    {
        $cartItems = Cart::with('product')
            ->where('user_id', Auth::id())
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang Anda kosong!');
        }

        $storeCount   = $cartItems->pluck('product.user_id')->unique()->count();
        $subtotal     = $cartItems->sum(fn($item) => $item->subtotal);
        $shippingCost = Order::SHIPPING_COST * $storeCount;
        $total        = $subtotal + $shippingCost;

        return view('pembeli.checkout.index', compact('cartItems', 'subtotal', 'shippingCost', 'total', 'storeCount'));
    }

    /**
     * Process checkout - creates order then redirects to simulated payment.
     */
    public function process(Request $request)
    {
        $request->validate([
            'shipping_address' => 'required|string|max:500',
            'phone'            => 'required|string|max:20',
            'payment_method'   => ['required', Rule::in(Order::PAYMENT_METHODS)],
            'notes'            => 'nullable|string|max:1000',
        ]);

        $orders = Order::createFromCart(Auth::id(), [
            'payment_method'   => $request->payment_method,
            'shipping_address' => $request->shipping_address,
            'phone'            => $request->phone,
            'notes'            => $request->notes,
        ]);

        if ($orders->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang Anda kosong!');
        }

        session(['pending_order_ids' => $orders->pluck('id')->all()]);

        return redirect()->route('checkout.payment');
    }

    /**
     * Show simulated payment page.
     */
    public function payment()
    {
        $order = $this->nextPendingOrder();

        if (!$order) {
            return redirect()->route('home')->with('error', 'Tidak ada pesanan yang menunggu pembayaran.');
        }

        return $this->paymentView($order);
    }

    /**
     * Simulate payment result.
     */
    public function simulatePayment(Order $order, string $result = 'success')
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        if ($order->status !== 'pending') {
            return redirect()->route('pembeli.orders.show', $order)
                ->with('error', 'Pesanan ini sudah dibayar atau dibatalkan');
        }

        if ($result === 'success') {
            $order->update(['status' => 'paid', 'paid_at' => now()]);

            if ($this->nextPendingOrder()) {
                return redirect()->route('checkout.payment')
                    ->with('success', "Pesanan #{$order->id} sudah dibayar. Lanjutkan pembayaran pesanan berikutnya.");
            }

            return redirect()->route('checkout.success', $order)
                ->with('success', 'Pembayaran berhasil!');
        } elseif ($result === 'pending') {
            return redirect()->route('pembeli.orders.show', $order)
                ->with('info', 'Pembayaran sedang diproses.');
        }

        $order->cancel();

        return redirect()->route('pembeli.orders.show', $order)
            ->with('error', 'Pembayaran dibatalkan. Stok produk telah dikembalikan.');
    }

    /**
     * Show success page.
     */
    public function success(Order $order)
    {
        // SEC-02: Pastikan hanya pemilik order yang bisa lihat halaman sukses ini
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        return view('pembeli.checkout.success', compact('order'));
    }

    /**
     * Pay for existing pending order (from order history).
     */
    public function payOrder(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        if ($order->status !== 'pending') {
            return redirect()->route('pembeli.orders.show', $order)
                ->with('error', 'Pesanan ini sudah dibayar atau dibatalkan');
        }

        session(['pending_order_ids' => [$order->id]]);

        return $this->paymentView($order);
    }

    private function nextPendingOrder(): ?Order
    {
        return Order::whereIn('id', session('pending_order_ids', []))
            ->where('user_id', Auth::id())
            ->where('status', 'pending')
            ->oldest('id')
            ->first();
    }

    private function paymentView(Order $order)
    {
        $remaining = Order::whereIn('id', session('pending_order_ids', []))
            ->where('user_id', Auth::id())
            ->where('status', 'pending')
            ->count();

        return view('pembeli.checkout.payment', ['order' => $order->load('items'), 'remaining' => $remaining]);
    }
}
