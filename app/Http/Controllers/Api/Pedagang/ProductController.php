<?php

namespace App\Http\Controllers\Api\Pedagang;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

/**
 * Baca data produk milik pedagang. Tambah, ubah, hapus, dan unggah gambar
 * memakai Api\ProductController.
 */
class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::where('user_id', $request->user()->id);

        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->paginate(10),
        ]);
    }

    public function show(Request $request, Product $product)
    {
        if ($product->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $product->load('reviews.user:id,name');
        $sold = $product->orderItems()->whereHas('order', fn($q) => $q->sale());

        return response()->json([
            'success' => true,
            'data' => $product,
            'total_sold' => (int) (clone $sold)->sum('quantity'),
            'total_revenue' => (float) $sold->sum('subtotal'),
            'average_rating' => $product->reviews->avg('rating'),
        ]);
    }

    /** Kategori aktif untuk dropdown form. */
    public function categories()
    {
        return response()->json([
            'success' => true,
            'data' => Category::active()->orderBy('name')->pluck('name'),
        ]);
    }

    /** Kategori milik produk pedagang, untuk filter daftar. */
    public function usedCategories(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => Product::where('user_id', $request->user()->id)->distinct()->pluck('category'),
        ]);
    }
}
