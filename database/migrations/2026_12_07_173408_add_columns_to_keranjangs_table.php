<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('keranjangs', function (Blueprint $table) {
            if (!Schema::hasColumn('keranjangs', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            }
            if (!Schema::hasColumn('keranjangs', 'barang_id')) {
                $table->foreignId('barang_id')->nullable()->after('user_id')->constrained('barangs')->cascadeOnDelete();
            }
            if (!Schema::hasColumn('keranjangs', 'qty')) {
                $table->unsignedInteger('qty')->default(1)->after('barang_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('keranjangs', function (Blueprint $table) {
            foreach (['qty', 'barang_id', 'user_id'] as $col) {
                if (Schema::hasColumn('keranjangs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};