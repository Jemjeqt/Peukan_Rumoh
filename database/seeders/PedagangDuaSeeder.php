<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PedagangDuaSeeder extends Seeder
{
    public function run(): void
    {
        // Akun demo memakai password yang diketahui umum.
        if (app()->isProduction()) {
            $this->command?->warn('Seeder akun demo dilewati di lingkungan produksi.');

            return;
        }

        // Create second merchant
        $pedagang2 = User::firstOrCreate(
            ['email' => 'pedagang2@peukanrumoh.com'],
            [
                'name'          => 'Pedagang Dua',
                'password'      => Hash::make('password'),
                'role'          => 'pedagang',
                'is_approved'   => true,
                'phone'         => '081298765432',
                'address'       => 'Pasar Induk, Kios No. 42',
                'store_name'    => 'Toko Segar Dua',
                'store_description' => 'Menjual aneka bahan pangan segar pilihan.',
            ]
        );

        $products = [
            [
                'name'        => 'Tomat Merah (500g)',
                'description' => 'Tomat merah segar pilihan, cocok untuk masak dan jus.',
                'price'       => 12000,
                'stock'       => 80,
                'category'    => 'Sayuran',
                'image'       => 'https://images.unsplash.com/photo-1546094096-0df4bcaaa337?w=400',
            ],
            [
                'name'        => 'Wortel Organik (500g)',
                'description' => 'Wortel organik segar, manis dan renyah.',
                'price'       => 10000,
                'stock'       => 60,
                'category'    => 'Sayuran',
                'image'       => 'https://images.unsplash.com/photo-1447175008436-054170c2e979?w=400',
            ],
            [
                'name'        => 'Pisang Cavendish (1 sisir)',
                'description' => 'Pisang cavendish manis dan bergizi.',
                'price'       => 20000,
                'stock'       => 45,
                'category'    => 'Buah',
                'image'       => 'https://images.unsplash.com/photo-1528825871115-3581a5387919?w=400',
            ],
            [
                'name'        => 'Tahu Putih (5 pcs)',
                'description' => 'Tahu putih segar, lembut dan kaya protein.',
                'price'       => 7000,
                'stock'       => 100,
                'category'    => 'Protein',
                'image'       => 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=400',
            ],
            [
                'name'        => 'Minyak Goreng (1L)',
                'description' => 'Minyak goreng sawit bening, tanpa kolesterol.',
                'price'       => 18000,
                'stock'       => 70,
                'category'    => 'Sembako',
                'image'       => 'https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?w=400',
            ],
        ];

        foreach ($products as $product) {
            Product::create(array_merge($product, [
                'user_id'   => $pedagang2->id,
                'is_active' => true,
            ]));
        }

        echo "✅ Pedagang Dua berhasil ditambahkan!\n";
        echo "📧 Email  : pedagang2@peukanrumoh.com\n";
        echo "🔑 Password: password\n";
        echo "📦 Produk : 5 produk baru\n";
    }
}
