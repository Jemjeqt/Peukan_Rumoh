<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('orders')->whereIn('payment_method', ['simulasi', 'transfer'])->update(['payment_method' => 'bank_transfer']);
    }

    public function down(): void
    {
        // Nilai lama (simulasi, transfer) sudah digabung dan tidak bisa dibedakan lagi.
    }
};
