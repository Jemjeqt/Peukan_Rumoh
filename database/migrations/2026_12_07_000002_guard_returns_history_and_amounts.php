<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const HISTORY_TABLES = ['orders', 'returns', 'reviews'];

    private const CHECKS = [
        'products_price_nonnegative' => ['products', 'price >= 0'],
        'carts_quantity_positive' => ['carts', 'quantity > 0'],
        'orders_amounts_nonnegative' => ['orders', 'total >= 0 and shipping_cost >= 0'],
        'order_items_amounts_nonnegative' => ['order_items', 'price >= 0 and subtotal >= 0'],
    ];

    public function up(): void
    {
        Schema::table('returns', fn (Blueprint $table) => $table->unique('order_id'));

        foreach (self::HISTORY_TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropForeign(['user_id']));
            Schema::table($name, fn (Blueprint $table) => $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete());
        }

        if ($this->supportsChecks()) {
            foreach (self::CHECKS as $constraint => [$table, $rule]) {
                DB::statement("alter table {$table} add constraint {$constraint} check ({$rule})");
            }
        }
    }

    public function down(): void
    {
        if ($this->supportsChecks()) {
            foreach (self::CHECKS as $constraint => [$table]) {
                DB::statement("alter table {$table} drop check {$constraint}");
            }
        }

        foreach (self::HISTORY_TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropForeign(['user_id']));
            Schema::table($name, fn (Blueprint $table) => $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete());
        }

        // Foreign key order_id tetap butuh indeks setelah indeks unik dilepas.
        if (!Schema::hasIndex('returns', 'returns_order_id_foreign')) {
            Schema::table('returns', fn (Blueprint $table) => $table->index('order_id', 'returns_order_id_foreign'));
        }
        Schema::table('returns', fn (Blueprint $table) => $table->dropUnique(['order_id']));
    }

    private function supportsChecks(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb']);
    }
};
