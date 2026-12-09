<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One purchase form for materials and ready-made products (owner decision 2026-12-09).
 * A purchase line holds either a material (bahan_id) or a bought-ready product (produk_id).
 * Rolling back is refused while product lines exist, so no purchase data is lost silently.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembelian_detail', function (Blueprint $table) {
            $table->unsignedBigInteger('bahan_id')->nullable()->change();
            $table->foreignId('produk_id')->nullable()->after('bahan_id')->constrained('produk')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('pembelian_detail')->whereNotNull('produk_id')->exists()
            || DB::table('pembelian_detail')->whereNull('bahan_id')->exists()) {
            throw new RuntimeException('Rollback refused: delete the product purchase lines first.');
        }

        Schema::table('pembelian_detail', function (Blueprint $table) {
            $table->dropConstrainedForeignId('produk_id');
            $table->unsignedBigInteger('bahan_id')->nullable(false)->change();
        });
    }
};
