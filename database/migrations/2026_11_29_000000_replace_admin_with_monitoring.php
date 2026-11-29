<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('violations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->timestamps();
        });

        Schema::table('users', fn (Blueprint $table) => $table->timestamp('suspended_until')->nullable());
        Schema::table('products', fn (Blueprint $table) => $table->string('rejection_reason')->nullable());
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('kurir_assigned_at')->nullable();
            $table->string('cancel_reason')->nullable();
        });

        // Akun lama dianggap terverifikasi supaya tidak terkunci.
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
        DB::table('orders')->where('status', 'ready_pickup')->update(['kurir_assigned_at' => now()]);

        DB::table('orders')->update(['total' => DB::raw('total - admin_fee')]);
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('admin_fee'));

        DB::table('users')->where('role', 'admin')->delete();
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['pembeli', 'pedagang', 'kurir'])->default('pembeli')->change();
        });
    }

    public function down(): void
    {
        // Akun admin yang terhapus tidak bisa dikembalikan.
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['pembeli', 'pedagang', 'kurir', 'admin'])->default('pembeli')->change();
        });
        Schema::table('orders', fn (Blueprint $table) => $table->decimal('admin_fee', 12, 2)->default(0)->after('total'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['kurir_assigned_at', 'cancel_reason']));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('rejection_reason'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('suspended_until'));
        Schema::dropIfExists('violations');
    }
};
