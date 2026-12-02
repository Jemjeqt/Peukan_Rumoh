<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_address', 500)->nullable()->change();
            $table->string('phone', 20)->nullable()->change();
            $table->decimal('total', 12, 2)->change();
            $table->enum('payment_method', ['cash', 'bank_transfer', 'e_wallet'])->nullable()->change();
        });

        Schema::table('users', fn (Blueprint $table) => $table->string('phone', 20)->nullable()->change());
        Schema::table('order_items', fn (Blueprint $table) => $table->decimal('subtotal', 12, 2)->change());
        Schema::table('reviews', fn (Blueprint $table) => $table->unsignedTinyInteger('rating')->default(5)->change());
        $sisaKolom = array_filter(['image_path', 'image_name'], fn ($kolom) => Schema::hasColumn('products', $kolom));
        if ($sisaKolom) {
            Schema::table('products', fn (Blueprint $table) => $table->dropColumn($sisaKolom));
        }
    }

    public function down(): void
    {
        Schema::table('reviews', fn (Blueprint $table) => $table->integer('rating')->default(5)->change());
        Schema::table('order_items', fn (Blueprint $table) => $table->decimal('subtotal', 10, 2)->change());
        Schema::table('users', fn (Blueprint $table) => $table->string('phone')->nullable()->change());

        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method')->nullable()->change();
            $table->decimal('total', 10, 2)->change();
            $table->string('phone')->nullable()->change();
            $table->string('shipping_address')->nullable()->change();
        });
    }
};
