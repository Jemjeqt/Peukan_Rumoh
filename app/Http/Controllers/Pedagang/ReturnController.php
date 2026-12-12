<?php

namespace App\Http\Controllers\Pedagang;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Support\Pemantau;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

        if (!$this->setujui($return)) {
            return back()->with('error', 'Permintaan return tidak dalam status menunggu');
        }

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

        $this->tolak($return, $validated['rejection_notes']);

        return back()->with('success', 'Permintaan return ditolak');
    }

    // For REPLACEMENT: Send replacement item via kurir
    public function sendReplacement(ProductReturn $return)
    {
        $this->authorizeOwner($return);

        if (!$this->kirimPengganti($return)) {
            return back()->with('error', 'Status tidak valid untuk mengirim barang pengganti');
        }

        return back()->with('success', 'Barang pengganti dikirim. Menunggu kurir mengantarkan ke pembeli.');
    }

    /** Dipakai halaman web dan API mobile. false = status atau jenis return tidak sesuai. */
    public function setujui(ProductReturn $return): bool
    {
        if ($return->status !== 'pending') {
            return false;
        }

        Pemantau::approveReturn($return);

        return true;
    }

    public function tolak(ProductReturn $return, string $catatan): void
    {
        $return->update([
            'status' => 'rejected',
            'rejection_notes' => $catatan,
        ]);
    }

    /** Melempar ValidationException jika stok kurang. false = status atau jenis tidak sesuai. */
    public function kirimPengganti(ProductReturn $return): bool
    {
        if ($return->status !== 'received' || $return->type !== 'replacement') {
            return false;
        }

        DB::transaction(function () use ($return) {
            $locked = ProductReturn::lockForUpdate()->find($return->id);
            if ($locked->status !== 'received') {
                throw ValidationException::withMessages(['stock' => 'Barang pengganti sudah dikirim.']);
            }

            foreach ($locked->order->items as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);
                if (!$product || $product->stock < $item->quantity) {
                    throw ValidationException::withMessages([
                        'stock' => "Stok {$item->product_name} tidak cukup untuk pengganti. Perlu {$item->quantity}, tersedia " . ($product->stock ?? 0) . '.',
                    ]);
                }
                $product->decrement('stock', $item->quantity);
            }

            $locked->update([
                'status' => 'replacement_shipping',
                'replacement_kurir_id' => Pemantau::pickKurir()?->id,
                'replacement_shipped_at' => now(),
            ]);
        });

        return true;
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

        $this->kirimRefund($return, $validated['refund_proof']);

        return back()->with('success', 'Bukti transfer dikirim. Menunggu konfirmasi pembeli.');
    }

    public function kirimRefund(ProductReturn $return, UploadedFile $bukti): void
    {
        $return->update([
            'status' => 'refund_sent',
            'refund_proof' => $bukti->store('refund_proofs', 'public'),
            'refund_sent_at' => now(),
        ]);
    }

    private function authorizeOwner(ProductReturn $return): void
    {
        abort_unless($return->order->containsProductsOf(auth()->id()), 403);
    }
}

