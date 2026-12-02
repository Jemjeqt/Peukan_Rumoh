<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('orders')
            ->whereNull('paid_at')
            ->whereNotIn('status', ['pending', 'cancelled'])
            ->update(['paid_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        // Pesanan yang paid_at-nya diisi dari created_at tidak bisa dibedakan dari yang dibayar sungguhan.
    }
};
