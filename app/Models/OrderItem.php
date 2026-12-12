<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'price',
        'quantity',
        'subtotal',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    /** Baris penjualan milik satu pedagang, opsional dalam rentang waktu bayar. */
    public function scopeSoldBy(Builder $query, int $sellerId, ?CarbonInterface $from = null, ?CarbonInterface $to = null): void
    {
        $query->whereHas('product', fn($q) => $q->where('user_id', $sellerId))
            ->whereHas('order', function ($q) use ($from, $to) {
                $q->sale();
                if ($from) {
                    $q->whereBetween('orders.paid_at', [$from, $to]);
                }
            });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
