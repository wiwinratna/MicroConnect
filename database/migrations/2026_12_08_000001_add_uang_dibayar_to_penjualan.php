<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cash handed over by the buyer at the cashier (owner decision 2026-12-08).
 * Receipt information only: it lets the receipt show Tunai / Kembali again after a
 * refresh or reprint. Journals, cash and revenue keep using penjualan.total.
 * Null for older sales and sales entered outside the cashier; the receipt then
 * treats the sale as paid exactly.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penjualan', function (Blueprint $table) {
            $table->decimal('uang_dibayar', 15, 2)->nullable()->after('total');
        });
    }

    public function down(): void
    {
        Schema::table('penjualan', function (Blueprint $table) {
            $table->dropColumn('uang_dibayar');
        });
    }
};
