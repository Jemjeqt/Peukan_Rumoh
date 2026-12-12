<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')
            ->whereNull('user_id')
            ->whereNotExists(fn ($query) => $query->from('order_items')->whereColumn('order_items.product_id', 'products.id'))
            ->delete();

        Schema::table('products', fn (Blueprint $table) => $table->dropForeign(['user_id']));
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('order_items', fn (Blueprint $table) => $table->dropForeign(['product_id']));
        Schema::table('order_items', fn (Blueprint $table) => $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete());
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropForeign(['product_id']));
        Schema::table('order_items', fn (Blueprint $table) => $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete());

        Schema::table('products', fn (Blueprint $table) => $table->dropForeign(['user_id']));
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
