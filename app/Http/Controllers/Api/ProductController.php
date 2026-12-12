<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Pemantau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('pedagang:id,name,store_name,store_logo')->active()->inStock();

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        $products = $query->latest()->paginate(min(max($request->integer('per_page', 15), 1), 100));

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    public function show(Product $product)
    {
        if (!$product->isSellable()) {
            return response()->json(['success' => false, 'message' => 'Produk tidak tersedia'], 404);
        }

        // isSellable() memuat relasi user lengkap; buang sebelum dikirim ke publik.
        $product->unsetRelation('user')->load('pedagang:id,name,store_name,store_logo');

        return response()->json([
            'success' => true,
            'data' => $product,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        if (!$user->isPedagang()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'price' => 'required|numeric|min:0|max:99999999.99',
            'stock' => 'required|integer|min:0|max:1000000',
            'category' => ['required', 'string', Rule::exists('categories', 'name')->where('is_active', true)],
            'is_active' => 'boolean',
        ]);

        $validated['user_id'] = $user->id;
        $validated['is_active'] = $request->boolean('is_active', true);

        $product = Product::create($validated);
        Pemantau::reviewProduct($product);

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil ditambahkan',
            'data' => $product,
        ], 201);
    }

    public function update(Request $request, Product $product)
    {
        $user = $request->user();

        if (!$user->isPedagang() || $product->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string|max:5000',
            'price' => 'sometimes|required|numeric|min:0|max:99999999.99',
            'stock' => 'sometimes|required|integer|min:0|max:1000000',
            'category' => ['sometimes', 'required', 'string', Rule::exists('categories', 'name')->where('is_active', true)],
            'is_active' => 'boolean',
            'stock_awal' => 'nullable|integer',
        ]);

        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }

        $stockAwal = $validated['stock_awal'] ?? null;
        unset($validated['stock_awal']);

        DB::transaction(function () use ($product, &$validated, $stockAwal) {
            if ($stockAwal === null || !isset($validated['stock'])) {
                return;
            }

            $stok = Product::lockForUpdate()->find($product->id)->stock;

            if ((int) $validated['stock'] === $stockAwal) {
                unset($validated['stock']);
            } elseif ($stok !== $stockAwal) {
                throw ValidationException::withMessages([
                    'stock' => "Stok berubah menjadi $stok selama form dibuka. Periksa angkanya lalu simpan lagi.",
                ]);
            }
        });

        $product->update($validated);
        Pemantau::reviewProduct($product, $request->boolean('is_active', true));

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil diupdate',
            'data' => $product,
        ]);
    }

    public function destroy(Request $request, Product $product)
    {
        $user = $request->user();

        if (!$user->isPedagang() || $product->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        if ($product->orderItems()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Produk sudah pernah dipesan dan tidak bisa dihapus. Nonaktifkan produk agar tidak tampil di toko.',
            ], 422);
        }

        if ($product->image && !str_starts_with($product->image, 'http') && Storage::disk('public')->exists($product->image)) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil dihapus',
        ]);
    }

    public function uploadImage(Request $request, Product $product)
    {
        $user = $request->user();

        if (!$user->isPedagang() || $product->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:10240',
        ]);

        // Delete old image
        if ($product->image && !str_starts_with($product->image, 'http') && Storage::disk('public')->exists($product->image)) {
            Storage::disk('public')->delete($product->image);
        }

        $path = $request->file('image')->store('products', 'public');
        $product->update(['image' => $path]);
        Pemantau::reviewProduct($product);

        return response()->json([
            'success' => true,
            'message' => 'Gambar berhasil diupload',
            'data' => [
                'image' => $path,
                'image_url' => asset('storage/' . $path),
            ],
        ]);
    }
}
