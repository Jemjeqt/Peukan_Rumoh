<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\Review;
use App\Models\User;
use App\Models\Violation;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Satu-satunya tempat aturan pemantauan dan tindakan otomatisnya.
 */
class Pemantau
{
    /** @return string[] syarat aktivasi yang belum dipenuhi */
    public static function missingRequirements(User $user): array
    {
        if ($user->isPembeli()) {
            return [];
        }

        $required = ['phone' => 'Nomor telepon', 'address' => 'Alamat'];
        if ($user->isPedagang()) {
            $required += ['store_name' => 'Nama toko', 'store_description' => 'Deskripsi toko'];
        }

        $missing = $user->hasVerifiedEmail() ? [] : ['Verifikasi email'];
        foreach ($required as $field => $label) {
            if (blank($user->$field)) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    public static function activate(User $user): void
    {
        if (!$user->is_approved && !self::missingRequirements($user)) {
            $user->update(['is_approved' => true]);
        }
    }

    /**
     * Menonaktifkan produk yang melanggar kriteria. Setelah diperbaiki, tahanan dilepas
     * dan produk tampil sesuai pilihan pedagang.
     */
    public static function reviewProduct(Product $product, bool $tampilkan = true): void
    {
        $reasons = [];
        if (blank($product->image)) {
            $reasons[] = 'foto belum ada';
        }
        if ($product->price <= 0) {
            $reasons[] = 'harga harus lebih dari 0';
        }

        $minimum = config('pemantauan.deskripsi_minimal');
        if (Str::length(trim((string) $product->description)) < $minimum) {
            $reasons[] = "deskripsi minimal $minimum karakter";
        }

        $text = $product->name . ' ' . $product->description;
        $banned = array_filter(
            config('pemantauan.kata_terlarang'),
            fn(string $word) => preg_match('/\b' . preg_quote($word, '/') . '\b/iu', $text) === 1
        );
        if ($banned) {
            $reasons[] = 'mengandung kata terlarang (' . implode(', ', $banned) . ')';
        }

        if ($reasons) {
            $product->update(['is_active' => false, 'rejection_reason' => Str::limit(implode('; ', $reasons), 250)]);
        } elseif ($product->rejection_reason) {
            $product->update(['is_active' => $tampilkan, 'rejection_reason' => null]);
        }
    }

    public static function checkRating(User $seller): void
    {
        if ($seller->isSuspended()) {
            return;
        }

        $reviews = Review::whereHas('product', fn($query) => $query->where('user_id', $seller->id))
            ->when($seller->suspended_until, fn($query, $since) => $query->where('created_at', '>', $since));

        if ($reviews->count() >= config('pemantauan.ulasan_minimal')
            && $reviews->avg('rating') < config('pemantauan.rating_minimal')) {
            self::suspend($seller);
        }
    }

    public static function recordViolation(User $user, string $type, Order $order): void
    {
        Violation::create(['user_id' => $user->id, 'order_id' => $order->id, 'type' => $type]);

        if ($user->isSuspended()) {
            return;
        }

        // Pelanggaran sebelum penangguhan terakhir sudah "dibayar" dan tidak dihitung lagi.
        $count = Violation::where('user_id', $user->id)
            ->where('created_at', '>', now()->subDays(config('pemantauan.periode_pelanggaran_hari')))
            ->when($user->suspended_until, fn($query, $since) => $query->where('created_at', '>', $since))
            ->count();

        if ($count >= config('pemantauan.pelanggaran_maksimal')) {
            self::suspend($user);
        }
    }

    private static function suspend(User $user): void
    {
        $user->forceFill(['suspended_until' => now()->addDays(config('pemantauan.lama_penangguhan_hari'))])->save();
    }

    /** Kurir aktif dengan tugas berjalan paling sedikit. */
    public static function pickKurir(?int $exceptId = null): ?User
    {
        return User::where('role', 'kurir')
            ->where('is_approved', true)
            ->notSuspended()
            ->when($exceptId, fn($query) => $query->whereKeyNot($exceptId))
            ->withCount([
                'deliveries as orders_count' => fn($query) => $query->whereIn('status', ['ready_pickup', 'shipped']),
                'returnPickups as pickups_count' => fn($query) => $query->whereIn('status', ['pickup', 'delivering']),
                'replacementDeliveries as replacements_count' => fn($query) => $query->where('status', 'replacement_shipping'),
            ])
            ->orderBy('id')
            ->get()
            ->sortBy(fn(User $kurir) => $kurir->orders_count + $kurir->pickups_count + $kurir->replacements_count)
            ->first();
    }

    public static function approveReturn(ProductReturn $return): void
    {
        $return->update([
            'status' => 'pickup',
            'kurir_id' => self::pickKurir()?->id,
            'approved_at' => now(),
        ]);
    }

    /** Menjalankan semua aturan berbasis waktu. Aman dijalankan berulang. */
    public static function run(): void
    {
        self::activatePendingAccounts();
        self::cancelUnpaidOrders();
        self::cancelUnprocessedOrders();
        self::completeDeliveredOrders();
        self::approveIgnoredReturns();
        self::reassignIdleDeliveries();
        self::assignWaitingTasks();
    }

    private static function activatePendingAccounts(): void
    {
        User::where('is_approved', false)->get()->each(fn(User $user) => self::activate($user));
    }

    private static function cancelUnpaidOrders(): void
    {
        $limit = now()->subHours(config('pemantauan.batas_bayar_jam'));

        self::each(
            Order::where('status', 'pending')->where('created_at', '<=', $limit),
            fn(Order $order) => $order->cancel('Tidak dibayar sampai batas waktu.')
        );
    }

    private static function cancelUnprocessedOrders(): void
    {
        self::cancelStalled(
            Order::where('status', 'paid')->where('paid_at', '<=', now()->subHours(config('pemantauan.batas_proses_jam'))),
            'Tidak diproses pedagang. Dana dikembalikan (simulasi).'
        );
        self::cancelStalled(
            Order::where('status', 'processing')->where('processed_at', '<=', now()->subHours(config('pemantauan.batas_siap_jam'))),
            'Tidak disiapkan pedagang sampai batas waktu. Dana dikembalikan (simulasi).'
        );
    }

    private static function cancelStalled($query, string $reason): void
    {
        self::each($query, function (Order $order) use ($reason) {
            $order->cancel($reason);

            $seller = $order->items->first()?->product?->user;
            if ($seller) {
                self::recordViolation($seller, 'pesanan_tidak_diproses', $order);
            }
        });
    }

    private static function completeDeliveredOrders(): void
    {
        $limit = now()->subDays(config('pemantauan.batas_konfirmasi_hari'));

        self::each(
            Order::where('status', 'delivered')->where('delivered_at', '<=', $limit),
            fn(Order $order) => $order->update(['status' => 'completed'])
        );
    }

    private static function approveIgnoredReturns(): void
    {
        $limit = now()->subDays(config('pemantauan.batas_respons_return_hari'));

        self::each(
            ProductReturn::where('status', 'pending')->where('created_at', '<=', $limit),
            fn(ProductReturn $return) => self::approveReturn($return)
        );
    }

    private static function reassignIdleDeliveries(): void
    {
        $limit = now()->subHours(config('pemantauan.batas_ambil_jam'));

        self::each(
            Order::where('status', 'ready_pickup')->whereNotNull('kurir_id')->where('kurir_assigned_at', '<=', $limit),
            function (Order $order) {
                $idle = $order->kurir;
                self::recordViolation($idle, 'pengiriman_tidak_diambil', $order);

                // Tanpa pengganti, tugas tetap pada kurir lama dan tenggatnya dihitung ulang.
                $order->update([
                    'kurir_id' => self::pickKurir($idle->id)?->id ?? $idle->id,
                    'kurir_assigned_at' => now(),
                ]);
            }
        );
    }

    /** Mengisi kurir untuk tugas yang dibuat saat tidak ada kurir tersedia. */
    private static function assignWaitingTasks(): void
    {
        self::each(Order::where('status', 'ready_pickup')->whereNull('kurir_id'), function (Order $order) {
            if ($kurir = self::pickKurir()) {
                $order->update(['kurir_id' => $kurir->id, 'kurir_assigned_at' => now()]);
            }
        });

        foreach (['pickup' => 'kurir_id', 'replacement_shipping' => 'replacement_kurir_id'] as $status => $column) {
            self::each(ProductReturn::where('status', $status)->whereNull($column), function (ProductReturn $return) use ($column) {
                if ($kurir = self::pickKurir()) {
                    $return->update([$column => $kurir->id]);
                }
            });
        }
    }

    /**
     * Mengunci tiap baris dan memeriksa ulang kondisinya, supaya tidak menimpa aksi pengguna yang bersamaan.
     */
    private static function each($query, Closure $action): void
    {
        foreach ((clone $query)->pluck('id') as $id) {
            DB::transaction(function () use ($query, $id, $action) {
                if ($model = (clone $query)->lockForUpdate()->find($id)) {
                    $action($model);
                }
            });
        }
    }
}
