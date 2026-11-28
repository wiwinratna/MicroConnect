<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Production is switched on (owner decision 2026-11-29): every UMKM that processes
 * materials may use it, whatever its level. Adds the material value and the other
 * production costs (wages, gas, electricity) to each production record, and adds the
 * 'produksi' feature to every level that has a stored feature list.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produksi', function (Blueprint $table) {
            $table->decimal('nilai_bahan', 15, 2)->default(0)->after('catatan');
            $table->decimal('biaya_lain', 15, 2)->default(0)->after('nilai_bahan');
        });

        foreach (DB::table('umkm_level')->get() as $level) {
            $fitur = json_decode($level->fitur ?? '[]', true) ?: [];
            if ($fitur !== [] && !in_array('produksi', $fitur, true)) {
                $fitur[] = 'produksi';
                DB::table('umkm_level')->where('id', $level->id)->update(['fitur' => json_encode(array_values($fitur))]);
            }
        }
    }

    public function down(): void
    {
        // Before this change production belonged to level 3 only.
        foreach (DB::table('umkm_level')->where('kode', '!=', 'L3')->get() as $level) {
            $fitur = json_decode($level->fitur ?? '[]', true) ?: [];
            if ($fitur !== []) {
                $fitur = array_values(array_diff($fitur, ['produksi']));
                DB::table('umkm_level')->where('id', $level->id)->update(['fitur' => json_encode($fitur)]);
            }
        }

        Schema::table('produksi', function (Blueprint $table) {
            $table->dropColumn(['nilai_bahan', 'biaya_lain']);
        });
    }
};
