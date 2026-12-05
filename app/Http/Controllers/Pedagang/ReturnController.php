<?php

namespace App\Http\Controllers\Pedagang;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Support\Pemantau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReturnController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        // Ambil ID produk milik pedagang ini
        $productIds = Product::where('user_id', $user->id)->pluck('id');

        // Filter: hanya return yang berkaitan dengan produk pedagang ini
        $query = ProductReturn::with(['user', 'order'])
            ->whereHas('order.items', fn($q) => $q->whereIn('product_id', $productIds));

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $returns = $query->latest()->paginate(10);

        return view('pedagang.returns.index', compact('returns'));
    }

    public function show(ProductReturn $return)
    {
        $this->authorizeOwner($return);

        $return->load(['user', 'order.items.product', 'kurir', 'replacementKurir']);

        return view('pedagang.returns.show', compact('return'));
    }

    public function approve(ProductReturn $return)
    {
        $this->authorizeOwner($return);

        if ($return->status !== 'pending') {
            return back()->with('error', 'Permintaan return tidak dalam status menunggu');
        }

        Pemantau::approveReturn($return);

        return back()->with('success', 'Return disetujui, menunggu kurir mengambil barang');
    }

    public function reject(Request $request, ProductReturn $return)
    {
        $this->authorizeOwner($return);

        if ($return->status !== 'pending') {
            return back()->with('error', 'Permintaan return tidak dalam status menunggu');
        }

        $validated = $request->validate([
            'rejection_notes' => 'required|string|max:500',
        ]);

        $return->update([
            'status' => 'rejected',
            'rejection_notes' => $validated['rejection_notes'],
        ]);

        return back()->with('success', 'Permintaan return ditolak');
    }

    // For REPLACEMENT: Send replacement item via kurir
    public function sendReplacement(ProductReturn $return)
    {
        $this->authorizeOwner($return);

        if ($return->status !== 'received' || $return->type !== 'replacement') {
            return back()->with('error', 'Status tidak valid untuk mengirim barang pengganti');
        }

        $return->update([
            'status' => 'replacement_shipping',
            'replacement_kurir_id' => Pemantau::pickKurir()?->id,
            'replacement_shipped_at' => now(),
        ]);

        return back()->with('success', 'Barang pengganti dikirim. Menunggu kurir mengantarkan ke pembeli.');
    }

    // For REFUND: Send money and upload proof
    public function sendRefund(Request $request, ProductReturn $return)
    {
        $this->authorizeOwner($return);

        if ($return->status !== 'received' || $return->type !== 'refund') {
            return back()->with('error', 'Status tidak valid untuk mengirim pengembalian uang');
        }

        $validated = $request->validate([
            'refund_proof' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $proofPath = $request->file('refund_proof')->store('refund_proofs', 'public');

        $return->update([
            'status' => 'refund_sent',
            'refund_proof' => $proofPath,
            'refund_sent_at' => now(),
        ]);

        return back()->with('success', 'Bukti transfer dikirim. Menunggu konfirmasi pembeli.');
    }

    private function authorizeOwner(ProductReturn $return): void
    {
        abort_unless($return->order->containsProductsOf(auth()->id()), 403);
    }
}

