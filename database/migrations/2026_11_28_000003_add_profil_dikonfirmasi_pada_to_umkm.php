<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Records when the UMKM owner first saved the business profile (Profil UMKM).
 * While empty, the UMKM is reminded after login to complete the profile, including
 * the inventory methods (owner request 2026-11-28). Existing UMKM are marked as
 * done so long-time users are not interrupted (BR-14 spirit).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('umkm', function (Blueprint $table) {
            $table->timestamp('profil_dikonfirmasi_pada')->nullable()->after('tanggal_aktivasi');
        });

        DB::table('umkm')->update(['profil_dikonfirmasi_pada' => now()]);
    }

    public function down(): void
    {
        Schema::table('umkm', function (Blueprint $table) {
            $table->dropColumn('profil_dikonfirmasi_pada');
        });
    }
};
