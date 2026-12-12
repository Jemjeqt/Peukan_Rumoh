<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('violations', function (Blueprint $table) {
            $table->enum('type', ['pesanan_tidak_diproses', 'pengiriman_tidak_diambil'])->change();
        });
    }

    public function down(): void
    {
        Schema::table('violations', fn (Blueprint $table) => $table->string('type')->change());
    }
};
