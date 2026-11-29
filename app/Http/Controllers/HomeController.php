<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;

class HomeController extends Controller
{
    /**
     * Halaman depan untuk tamu.
     */
    public function welcome()
    {
        return view('welcome', [
            'kategori' => $this->kategori(),
            'produk' => $this->produkTerbaru(4),
        ]);
    }

    /**
     * Beranda pengguna yang sudah masuk.
     */
    public function index()
    {
        $userId = auth()->id();

        return view('pembeli.home', [
            'kategori' => $this->kategori(),
            'produk' => $this->produkTerbaru(5),
            'pesananBerjalan' => Order::with('items.product.pedagang')
                ->where('user_id', $userId)
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->latest()
                ->first(),
            'pedagang' => User::where('role', 'pedagang')
                ->where('is_approved', true)
                ->notSuspended()
                ->whereHas('products', fn($query) => $query->active()->inStock())
                ->limit(6)
                ->get(),
        ]);
    }

    private function produkTerbaru(int $banyak): Collection
    {
        return Product::active()->inStock()->with('pedagang')->latest()->limit($banyak)->get();
    }

    /** Kategori yang punya produk dijual, beserta satu produk sebagai fotonya. */
    private function kategori(): Collection
    {
        return Category::active()->get()->each(function (Category $kategori) {
            $kategori->contoh = Product::active()->inStock()
                ->where('category', $kategori->name)
                ->latest()
                ->first();
        })->filter(fn(Category $kategori) => $kategori->contoh)->values();
    }
}
