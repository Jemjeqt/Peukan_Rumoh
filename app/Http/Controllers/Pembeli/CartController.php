<?php

namespace App\Http\Controllers\Pembeli;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    /**
     * Display the cart.
     */
    public function index()
    {
        $cartItems = Cart::with('product')
            ->where('user_id', auth()->id())
            ->get();
            
        $total = $cartItems->sum(fn($item) => $item->subtotal);
        
        $storeCount = $cartItems->pluck('product.user_id')->unique()->count();

        $tambahan = Product::active()->inStock()
            ->whereIn('user_id', $cartItems->pluck('product.user_id')->unique())
            ->whereNotIn('id', $cartItems->pluck('product_id'))
            ->latest()
            ->limit(4)
            ->get();

        return view('pembeli.cart.index', compact('cartItems', 'total', 'storeCount', 'tambahan'));
    }

    /**
     * Add item to cart.
     */
    public function add(Request $request, Product $product)
    {
        if (!$product->isSellable() || $product->stock < 1) {
            throw ValidationException::withMessages(['quantity' => 'Produk sedang tidak tersedia.']);
        }

        $request->validate([
            'quantity' => 'integer|min:1|max:' . $product->stock,
        ]);

        $quantity = $request->input('quantity', 1);

        $cartItem = Cart::where('user_id', auth()->id())
            ->where('product_id', $product->id)
            ->first();

        if ($cartItem) {
            $cartItem->update([
                'quantity' => min($cartItem->quantity + $quantity, $product->stock)
            ]);
        } else {
            Cart::create([
                'user_id' => auth()->id(),
                'product_id' => $product->id,
                'quantity' => $quantity,
            ]);
        }

        return redirect()->back()->with('success', 'Produk ditambahkan ke keranjang');
    }

    /**
     * Update cart item quantity.
     */
    public function update(Request $request, Cart $cart)
    {
        // Pastikan cart item milik user yang sedang login
        if ($cart->user_id !== auth()->id()) {
            abort(403, 'Akses ditolak. Item cart bukan milik Anda.');
        }

        $request->validate([
            'quantity' => 'required|integer|min:1|max:' . $cart->product->stock,
        ]);

        $cart->update(['quantity' => $request->quantity]);

        return redirect()->back()->with('success', 'Keranjang diperbarui');
    }

    /**
     * Remove item from cart.
     */
    public function remove(Cart $cart)
    {
        // Pastikan cart item milik user yang sedang login
        if ($cart->user_id !== auth()->id()) {
            abort(403, 'Akses ditolak. Item cart bukan milik Anda.');
        }

        $cart->delete();

        return redirect()->back()->with('success', 'Produk dihapus dari keranjang');
    }

    /**
     * Clear entire cart.
     */
    public function clear()
    {
        Cart::where('user_id', auth()->id())->delete();

        return redirect()->back()->with('success', 'Keranjang dikosongkan');
    }
}
