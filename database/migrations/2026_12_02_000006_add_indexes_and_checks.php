<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CHECKS = [
        'products_stock_nonnegative' => ['products', 'stock >= 0'],
        'reviews_rating_range' => ['reviews', 'rating between 1 and 5'],
        'order_items_quantity_positive' => ['order_items', 'quantity > 0'],
    ];

    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index('status');
            $table->index('paid_at');
            $table->index(['seller_id', 'status']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index('category');
            $table->index('is_active');
            $table->index(['user_id', 'is_active']);
        });

        if ($this->supportsChecks()) {
            foreach (self::CHECKS as $name => [$table, $rule]) {
                DB::statement("alter table {$table} add constraint {$name} check ({$rule})");
            }
        }
    }

    public function down(): void
    {
        if ($this->supportsChecks()) {
            foreach (self::CHECKS as $name => [$table]) {
                DB::statement("alter table {$table} drop check {$name}");
            }
        }

        Schema::table('products', function (Blueprint $table) {
            $table->index('user_id');
            $table->dropIndex(['user_id', 'is_active']);
            $table->dropIndex(['is_active']);
            $table->dropIndex(['category']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index('seller_id');
            $table->dropIndex(['seller_id', 'status']);
            $table->dropIndex(['paid_at']);
            $table->dropIndex(['status']);
        });
    }

    private function supportsChecks(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb']);
    }
};
