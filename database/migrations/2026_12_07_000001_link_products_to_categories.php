<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nama kategori yang belum terdaftar didaftarkan dulu supaya foreign key tidak gagal dan produk tidak berubah.
        $belumTerdaftar = DB::table('products')
            ->whereNotIn('category', DB::table('categories')->select('name'))
            ->distinct()
            ->pluck('category');

        foreach ($belumTerdaftar as $nama) {
            DB::table('categories')->insertOrIgnore(['name' => $nama, 'created_at' => now(), 'updated_at' => now()]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->string('category')->change();
            $table->foreign('category')->references('name')->on('categories')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropForeign(['category']));
        Schema::table('products', fn (Blueprint $table) => $table->string('category')->default('general')->change());
    }
};
