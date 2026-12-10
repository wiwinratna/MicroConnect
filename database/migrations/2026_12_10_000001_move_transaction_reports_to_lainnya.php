<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Owner decision 2026-12-10: for Level 2 (Berkembang) and Level 3 (Lanjut) the purchase,
 * sales and receivable reports move into the "Lainnya" menu of the Laporan Keuangan page
 * (marker 'lainnya:<report>' in umkm_level.fitur), so the report tabs fit on one row.
 * Only reports the level actually has get a marker; Admin can change it on Laporan per Level.
 * Levels with an empty list keep using FeatureAccess defaults, which carry the same markers.
 */
return new class extends Migration
{
    private const LEVEL = ['L2', 'L3'];

    private const LAPORAN = ['laporan_pembelian', 'laporan_penjualan', 'piutang'];

    public function up(): void
    {
        $this->ubah(function (array $fitur): array {
            foreach (self::LAPORAN as $kode) {
                if (in_array($kode, $fitur, true)) {
                    $fitur[] = "lainnya:{$kode}";
                }
            }

            return $fitur;
        });
    }

    public function down(): void
    {
        $hapus = array_map(fn ($k) => "lainnya:{$k}", self::LAPORAN);
        $this->ubah(fn (array $fitur): array => array_filter($fitur, fn ($k) => !in_array($k, $hapus, true)));
    }

    private function ubah(callable $fn): void
    {
        foreach (DB::table('umkm_level')->whereIn('kode', self::LEVEL)->get() as $level) {
            $fitur = json_decode($level->fitur ?? '[]', true) ?: [];

            if ($fitur === []) {
                continue;
            }

            DB::table('umkm_level')->where('id', $level->id)
                ->update(['fitur' => json_encode(array_values(array_unique($fn($fitur))))]);
        }
    }
};
