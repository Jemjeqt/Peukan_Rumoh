<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class UatPedagangSeeder extends Seeder
{
    public function run(): void
    {
        // Akun demo memakai password yang diketahui umum.
        if (app()->isProduction()) {
            $this->command?->warn('Seeder akun demo dilewati di lingkungan produksi.');

            return;
        }

        $pedagang = User::where('email', 'pedagang2@peukanrumoh.com')->firstOrFail();
        $pedagangLain = User::where('email', 'pedagang@peukanrumoh.com')->firstOrFail();
        $pembeli = User::where('email', 'pembeli@peukanrumoh.com')->firstOrFail();
        $kurir = User::where('email', 'kurir@peukanrumoh.com')->firstOrFail();

        $produk = Product::where('user_id', $pedagang->id)->orderBy('id')->get();
        $produkLain = Product::where('user_id', $pedagangLain->id)->orderBy('id')->firstOrFail();

        $buatOrder = function (array $atribut, array $item) use ($pembeli) {
            $order = Order::create(array_merge([
                'user_id' => $pembeli->id,
                'shipping_address' => 'Jl. Teuku Umar No. 21, Banda Aceh',
                'phone' => '081234567893',
                'payment_method' => 'bank_transfer',
                'seller_id' => $item[0]['product']->user_id,
            ], $atribut));

            foreach ($item as $baris) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $baris['product']->id,
                    'product_name' => $baris['product']->name,
                    'price' => $baris['product']->price,
                    'quantity' => $baris['qty'],
                    'subtotal' => $baris['product']->price * $baris['qty'],
                ]);
            }

            return $order;
        };

        $orderPaid = $buatOrder(
            ['status' => 'paid', 'paid_at' => now()->subHours(2), 'total' => 0],
            [['product' => $produk[0], 'qty' => 2], ['product' => $produk[1], 'qty' => 1]]
        );

        $orderProcessing = $buatOrder(
            ['status' => 'processing', 'paid_at' => now()->subDay(), 'total' => 0],
            [['product' => $produk[2], 'qty' => 1]]
        );

        $orderReadyPickup = $buatOrder(
            ['status' => 'ready_pickup', 'paid_at' => now()->subDay(), 'kurir_assigned_at' => now(), 'kurir_id' => $kurir->id, 'total' => 0],
            [['product' => $produk[3], 'qty' => 3]]
        );

        $orderSelesai = $buatOrder(
            ['status' => 'completed', 'paid_at' => now()->subDays(3), 'delivered_at' => now()->subDays(2), 'kurir_id' => $kurir->id, 'total' => 0],
            [['product' => $produk[0], 'qty' => 1], ['product' => $produk[4], 'qty' => 2]]
        );

        $orderReturnRefund = $buatOrder(
            ['status' => 'completed', 'paid_at' => now()->subDays(5), 'delivered_at' => now()->subDays(4), 'kurir_id' => $kurir->id, 'total' => 0],
            [['product' => $produk[1], 'qty' => 1]]
        );

        $orderReturnReplacement = $buatOrder(
            ['status' => 'completed', 'paid_at' => now()->subDays(7), 'delivered_at' => now()->subDays(6), 'kurir_id' => $kurir->id, 'total' => 0],
            [['product' => $produk[2], 'qty' => 1]]
        );

        $orderReturnReject = $buatOrder(
            ['status' => 'completed', 'paid_at' => now()->subDays(9), 'delivered_at' => now()->subDays(8), 'kurir_id' => $kurir->id, 'total' => 0],
            [['product' => $produk[3], 'qty' => 1]]
        );

        // Order milik pedagang lain, dipakai untuk uji isolasi data
        $buatOrder(
            ['status' => 'paid', 'paid_at' => now()->subHours(5), 'total' => 0],
            [['product' => $produkLain, 'qty' => 2]]
        );

        Order::where('total', 0)->get()->each(function (Order $order) {
            $order->update([
                'total' => $order->items()->sum('subtotal') + Order::SHIPPING_COST,
                'shipping_cost' => Order::SHIPPING_COST,
            ]);
        });

        ProductReturn::create([
            'user_id' => $pembeli->id,
            'order_id' => $orderReturnRefund->id,
            'reason' => 'Tomat yang diterima sudah lembek dan tidak layak konsumsi.',
            'type' => 'refund',
            'status' => 'pending',
        ]);

        ProductReturn::create([
            'user_id' => $pembeli->id,
            'order_id' => $orderReturnReplacement->id,
            'kurir_id' => $kurir->id,
            'reason' => 'Wortel tidak sesuai jumlah pada pesanan.',
            'type' => 'replacement',
            'status' => 'received',
            'approved_at' => now()->subDays(2),
            'received_at' => now()->subDay(),
        ]);

        ProductReturn::create([
            'user_id' => $pembeli->id,
            'order_id' => $orderReturnReject->id,
            'reason' => 'Produk tidak sesuai deskripsi.',
            'type' => 'refund',
            'status' => 'pending',
        ]);

        $ulasan = [
            ['product' => $produk[0], 'order' => $orderSelesai, 'rating' => 5, 'comment' => 'Tomat segar, pengiriman cepat.'],
            ['product' => $produk[4], 'order' => $orderSelesai, 'rating' => 4, 'comment' => 'Kualitas bagus, kemasan rapi.'],
            ['product' => $produk[1], 'order' => $orderReturnRefund, 'rating' => 5, 'comment' => 'Wortel manis dan renyah.'],
            ['product' => $produk[2], 'order' => $orderReturnReplacement, 'rating' => 3, 'comment' => 'Barang kurang sesuai jumlah.'],
        ];

        foreach ($ulasan as $baris) {
            Review::create([
                'user_id' => $pembeli->id,
                'product_id' => $baris['product']->id,
                'order_id' => $baris['order']->id,
                'rating' => $baris['rating'],
                'comment' => $baris['comment'],
            ]);
        }

        Review::create([
            'user_id' => $pembeli->id,
            'product_id' => $produkLain->id,
            'order_id' => Order::whereHas('items', fn($q) => $q->where('product_id', $produkLain->id))->first()->id,
            'rating' => 1,
            'comment' => 'Ulasan milik pedagang lain.',
        ]);
    }
}
