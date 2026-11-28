<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Product origin (owner decision 2026-11-29), so one UMKM can mix goods it makes with
 * goods it buys ready to resell:
 *   dibuat  = made or uses materials (has a recipe),
 *   dibeli  = bought ready and resold (stock added directly, no recipe),
 *   layanan = service or item without stock.
 * Existing products: with a recipe -> dibuat, without -> layanan, so no old sale
 * suddenly needs stock.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produk', function (Blueprint $table) {
            $table->enum('asal', ['dibuat', 'dibeli', 'layanan'])->default('layanan')->after('satuan');
        });

        DB::table('produk')->whereIn('id', DB::table('produk_bahan')->select('produk_id'))->update(['asal' => 'dibuat']);
    }

    public function down(): void
    {
        Schema::table('produk', function (Blueprint $table) {
            $table->dropColumn('asal');
        });
    }
};
