<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->timestamp('processed_at')->nullable());
        // Pesanan yang sedang diproses mendapat tenggat penuh sejak migrasi.
        DB::table('orders')->where('status', 'processing')->update(['processed_at' => now()]);

        Schema::table('users', fn (Blueprint $table) => $table->string('avatar')->nullable());

        Schema::table('reviews', function (Blueprint $table) {
            $table->string('reply', 500)->nullable();
            $table->timestamp('replied_at')->nullable();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::table('reviews', fn (Blueprint $table) => $table->dropColumn(['reply', 'replied_at']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('avatar'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('processed_at'));
    }
};
