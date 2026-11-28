<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the cash summary report (ringkasan_kas) to every level that already has a
 * stored feature list, and moves Jurnal Umum, Pembelian and Penjualan reports of
 * the Dasar level under "Laporan lainnya" (marker 'lainnya:<report>'), owner
 * decision 2026-11-28. Levels with an empty list keep using FeatureAccess defaults.
 */
return new class extends Migration
{
    private const LAINNYA_DASAR = ['jurnal_umum', 'laporan_pembelian', 'laporan_penjualan'];

    public function up(): void
    {
        foreach (DB::table('umkm_level')->get() as $level) {
            $fitur = json_decode($level->fitur ?? '[]', true) ?: [];

            if ($fitur === []) {
                continue;
            }

            $fitur[] = 'ringkasan_kas';

            if ((int) $level->urutan === 1 || $level->kode === 'L1') {
                foreach (self::LAINNYA_DASAR as $kode) {
                    if (in_array($kode, $fitur, true)) {
                        $fitur[] = "lainnya:{$kode}";
                    }
                }
            }

            DB::table('umkm_level')->where('id', $level->id)
                ->update(['fitur' => json_encode(array_values(array_unique($fitur)))]);
        }
    }

    public function down(): void
    {
        foreach (DB::table('umkm_level')->get() as $level) {
            $fitur = json_decode($level->fitur ?? '[]', true) ?: [];

            if ($fitur === []) {
                continue;
            }

            $fitur = array_values(array_filter(
                $fitur,
                fn ($k) => $k !== 'ringkasan_kas' && !str_starts_with($k, 'lainnya:')
            ));

            DB::table('umkm_level')->where('id', $level->id)->update(['fitur' => json_encode($fitur)]);
        }
    }
};
