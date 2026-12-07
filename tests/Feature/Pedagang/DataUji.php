<?php

namespace Tests\Feature\Pedagang;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\User;

/** Pembuat data uji bersama untuk test modul pedagang. */
trait DataUji
{
    protected function user(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes + ['role' => $role, 'is_approved' => true]);
    }

    protected function product(User $owner, array $attributes = []): Product
    {
        return Product::create($attributes + [
            'user_id' => $owner->id,
            'name' => 'Tomat',
            'description' => 'Tomat merah segar dari petani lokal.',
            'price' => 10000,
            'stock' => 5,
            'category' => 'Sayuran',
            'image' => 'https://contoh.test/tomat.jpg',
        ]);
    }

    protected function order(Product $product, array $attributes = [], int $lines = 1): Order
    {
        $order = Order::create($attributes + [
            'user_id' => $this->user('pembeli')->id,
            'seller_id' => $product->user_id,
            'total' => 15000,
            'shipping_cost' => 5000,
            'status' => 'completed',
            'paid_at' => now(),
            'shipping_address' => 'Jalan Rahasia 7',
        ]);

        for ($i = 0; $i < $lines; $i++) {
            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'price' => 10000,
                'quantity' => 1,
                'subtotal' => 10000,
            ]);
        }

        return $order;
    }

    protected function productForm(Product $product, array $changes = []): array
    {
        return $changes + [
            'name' => $product->name,
            'description' => $product->description,
            'price' => $product->price,
            'stock' => $product->stock,
            'category' => $product->category,
        ];
    }

    protected function returnFor(Order $order, array $attributes): ProductReturn
    {
        return ProductReturn::create($attributes + [
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'reason' => 'Rusak',
        ]);
    }

    protected function dashboard(User $seller)
    {
        return $this->actingAs($seller)->get(route('pedagang.dashboard'))->assertOk();
    }
}
