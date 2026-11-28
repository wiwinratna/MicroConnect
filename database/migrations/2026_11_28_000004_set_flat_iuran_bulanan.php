<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Monthly dues become a flat Rp50.000 for every level, following KADIN's rule
 * (owner decision 2026-11-28; replaces Rp0 / Rp20.000 / Rp30.000). Bills already
 * issued are not changed. Rollback restores the previous per-level amounts.
 */
return new class extends Migration
{
    private const SEBELUMNYA = ['L1' => 0, 'L2' => 20000, 'L3' => 30000];

    public function up(): void
    {
        DB::table('umkm_level')->update(['iuran_bulanan' => 50000]);
    }

    public function down(): void
    {
        foreach (self::SEBELUMNYA as $kode => $nominal) {
            DB::table('umkm_level')->where('kode', $kode)->update(['iuran_bulanan' => $nominal]);
        }
    }
};
