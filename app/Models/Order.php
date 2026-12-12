<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Notifications\TugasBaru;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const SHIPPING_COST = 5000; // Rp 5.000 ongkos kirim

    public const PAYMENT_METHODS = ['cash', 'bank_transfer', 'e_wallet'];

    protected $fillable = [
        'user_id',
        'seller_id',
        'kurir_id',
        'total',
        'shipping_cost',
        'status',
        'payment_method',
        'shipping_address',
        'phone',
        'notes',
        'paid_at',
        'processed_at',
        'picked_up_at',
        'delivered_at',
        'kurir_assigned_at',
        'cancel_reason',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'paid_at' => 'datetime',
        'processed_at' => 'datetime',
        'picked_up_at' => 'datetime',
        'delivered_at' => 'datetime',
        'kurir_assigned_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updated(function (Order $order) {
            if ($order->wasChanged('status') && $order->status === 'paid') {
                $order->items()->with('product.user')->get()->pluck('product.user')->filter()->unique('id')
                    ->each->notify(new TugasBaru(
                        'Pesanan baru',
                        "Pesanan #{$order->id} sudah dibayar dan menunggu diproses.",
                        route('pedagang.orders.show', $order, false),
                    ));
            }

            if ($order->wasChanged(['status', 'kurir_id']) && $order->status === 'ready_pickup') {
                $order->kurir()->first()?->notify(new TugasBaru(
                    'Tugas antar baru',
                    "Pesanan #{$order->id} siap diambil.",
                    route('kurir.deliveries.show', $order, false),
                ));
            }
        });
    }

    /** Pesanan yang pernah dibayar. paid_at adalah satu-satunya penanda, termasuk untuk pesanan yang dibatalkan setelah dibayar. */
    public function scopePaidOnce(Builder $query): void
    {
        $query->whereNotNull('paid_at');
    }

    /** Penjualan yang dihitung sebagai pendapatan: dibayar, tidak batal, dananya tidak dikembalikan. */
    public function scopeSale(Builder $query): void
    {
        $query->paidOnce()
            ->where('status', '!=', 'cancelled')
            ->whereDoesntHave('productReturn', fn($q) => $q->where('type', 'refund')->where('status', 'completed'));
    }

    public function wasPaid(): bool
    {
        return $this->paid_at !== null;
    }

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function kurir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kurir_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function productReturn()
    {
        return $this->hasOne(ProductReturn::class);
    }

    /**
     * Membuat satu pesanan per toko dari isi keranjang. Mengembalikan koleksi kosong jika keranjang kosong.
     */
    public static function createFromCart(int $userId, array $attributes): Collection
    {
        return DB::transaction(function () use ($userId, $attributes) {
            $lines = Cart::where('user_id', $userId)->get()->map(function (Cart $cart) {
                $product = Product::lockForUpdate()->find($cart->product_id);

                if (!$product || !$product->isSellable()) {
                    throw ValidationException::withMessages([
                        'stock' => "Produk '" . ($product?->name ?? 'tidak diketahui') . "' sudah tidak dijual.",
                    ]);
                }

                if ($product->stock < $cart->quantity) {
                    throw ValidationException::withMessages([
                        'stock' => "Stok produk '{$product->name}' tidak mencukupi. " .
                            "Tersedia: {$product->stock}, diminta: {$cart->quantity}.",
                    ]);
                }

                return ['product' => $product, 'quantity' => $cart->quantity];
            });

            $orders = $lines->groupBy(fn($line) => $line['product']->user_id)->map(function ($storeLines, $sellerId) use ($userId, $attributes) {
                $subtotal = $storeLines->sum(fn($line) => $line['quantity'] * $line['product']->price);

                $order = self::create($attributes + [
                    'user_id' => $userId,
                    'seller_id' => $sellerId,
                    'total' => $subtotal + self::SHIPPING_COST,
                    'shipping_cost' => self::SHIPPING_COST,
                    'status' => 'pending',
                ]);

                foreach ($storeLines as ['product' => $product, 'quantity' => $quantity]) {
                    $order->items()->create([
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'price' => $product->price,
                        'quantity' => $quantity,
                        'subtotal' => $quantity * $product->price,
                    ]);
                    $product->decrement('stock', $quantity);
                }

                return $order->load('items');
            })->values();

            Cart::where('user_id', $userId)->delete();

            return $orders;
        });
    }

    /**
     * Membatalkan pesanan dan mengembalikan stok.
     */
    public function cancel(?string $reason = null): void
    {
        DB::transaction(function () use ($reason) {
            $this->update(['status' => 'cancelled', 'cancel_reason' => $reason]);

            foreach ($this->items as $item) {
                $item->product?->increment('stock', $item->quantity);
            }
        });
    }

    /** Pembeli, pedagang, dan kurir yang terlibat di pesanan ini, termasuk kurir return. */
    public function involves(int ...$userIds): bool
    {
        $pihak = collect([
            $this->user_id,
            $this->kurir_id,
            $this->productReturn?->kurir_id,
            $this->productReturn?->replacement_kurir_id,
            $this->seller_id,
        ])->filter();

        return collect($userIds)->every(fn(int $id) => $pihak->contains($id));
    }

    public function containsProductsOf(int $userId): bool
    {
        return $this->seller_id === $userId;
    }

    // Status helpers
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'warning',
            'paid' => 'info',
            'processing' => 'primary',
            'ready_pickup' => 'secondary',
            'shipped' => 'info',
            'delivered' => 'warning',
            'completed' => 'success',
            'cancelled' => 'danger',
            default => 'secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Menunggu Pembayaran',
            'paid' => 'Sudah Dibayar',
            'processing' => 'Diproses',
            'ready_pickup' => 'Siap Diambil Kurir',
            'shipped' => 'Dalam Pengiriman',
            'delivered' => 'Menunggu Konfirmasi',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }
}
