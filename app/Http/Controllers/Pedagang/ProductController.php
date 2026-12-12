<?php

namespace App\Http\Controllers\Pedagang;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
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
        $query = Product::where('user_id', auth()->id());

        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $products = $query->latest()->paginate(10);
        $categories = Product::where('user_id', auth()->id())
            ->distinct()
            ->pluck('category');

        return view('pedagang.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::active()->orderBy('name')->pluck('name')->toArray();
        
        return view('pedagang.products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'price' => 'required|numeric|min:0|max:99999999.99',
            'stock' => 'required|integer|min:0|max:1000000',
            'category' => ['required', 'string', Rule::exists('categories', 'name')->where('is_active', true)],
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10240',
            'is_active' => 'boolean',
        ]);

        $validated['user_id'] = auth()->id();
        $validated['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $product = Product::create($validated);
        Pemantau::reviewProduct($product);

        return $this->savedResponse($product, 'Produk berhasil ditambahkan');
    }

    private function savedResponse(Product $product, string $message)
    {
        $redirect = redirect()->route('pedagang.products.index')->with('success', $message);

        return $product->rejection_reason
            ? $redirect->with('warning', "Produk dinonaktifkan otomatis: {$product->rejection_reason}.")
            : $redirect;
    }

    public function show(Product $product)
    {
        // Ensure pedagang only views their own products
        if ((int) $product->user_id !== (int) auth()->id()) {
            abort(403);
        }

        $product->load('reviews.user');

        $sold = $product->orderItems()->whereHas('order', fn($q) => $q->sale());
        $totalSold    = (clone $sold)->sum('quantity');
        $totalRevenue = $sold->sum('subtotal');
        $avgRating    = $product->reviews->avg('rating');

        return view('pedagang.products.show', compact('product', 'totalSold', 'totalRevenue', 'avgRating'));
    }

    public function edit(Product $product)
    {
        // Ensure pedagang only edits their own products
        if ((int) $product->user_id !== (int) auth()->id()) {
            abort(403);
        }

        $categories = Category::active()->orderBy('name')->pluck('name')->toArray();

        return view('pedagang.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        if ((int) $product->user_id !== (int) auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'price' => 'required|numeric|min:0|max:99999999.99',
            'stock' => 'required|integer|min:0|max:1000000',
            'category' => ['required', 'string', Rule::exists('categories', 'name')->where('is_active', true)],
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10240',
            'is_active' => 'boolean',
            'stock_awal' => 'nullable|integer',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $stockAwal = $validated['stock_awal'] ?? null;
        unset($validated['stock_awal']);

        DB::transaction(function () use ($request, $product, $validated, $stockAwal) {
            $stok = Product::lockForUpdate()->find($product->id)->stock;

            if ($stockAwal !== null) {
                if ((int) $validated['stock'] === (int) $stockAwal) {
                    unset($validated['stock']);
                } elseif ($stok !== (int) $stockAwal) {
                    throw ValidationException::withMessages([
                        'stock' => "Stok berubah menjadi $stok selama form dibuka. Periksa angkanya lalu simpan lagi.",
                    ]);
                }
            }

            if ($request->hasFile('image')) {
                // Delete old image
                if ($product->image && !str_starts_with($product->image, 'http') && Storage::disk('public')->exists($product->image)) {
                    Storage::disk('public')->delete($product->image);
                }
                $validated['image'] = $request->file('image')->store('products', 'public');
            }

            $product->update($validated);
        });

        $product->refresh();
        Pemantau::reviewProduct($product, $validated['is_active']);

        return $this->savedResponse($product, 'Produk berhasil diupdate');
    }

    public function destroy(Product $product)
    {
        if ((int) $product->user_id !== (int) auth()->id()) {
            abort(403);
        }

        if ($product->orderItems()->exists()) {
            $message = 'Produk sudah pernah dipesan dan tidak bisa dihapus. Nonaktifkan produk agar tidak tampil di toko.';

            return back()->with('error', $message);
        }

        if ($product->image && !str_starts_with($product->image, 'http') && Storage::disk('public')->exists($product->image)) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return redirect()->route('pedagang.products.index')->with('success', 'Produk berhasil dihapus');
    }
}
