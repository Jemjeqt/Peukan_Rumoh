<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('returns', fn (Blueprint $table) => $table->renameColumn('admin_notes', 'rejection_notes'));
    }

    public function down(): void
    {
        Schema::table('returns', fn (Blueprint $table) => $table->renameColumn('rejection_notes', 'admin_notes'));
    }
};
