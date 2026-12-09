<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Owner decision 2026-12-09: the assessment focuses on micro businesses for now (supervisor's
 * direction), so the "above the micro limit" options for omzet (> Rp2 miliar) and modal
 * (> Rp1 miliar) are removed, as in Tabel 3.6 of the thesis. An option that was already chosen
 * is kept, so assessment history stays intact (BR-04). Workforce > 4 stays and is still flagged.
 */
return new class extends Migration
{
    /** [indicator name prefix, option text, nilai_min] */
    private const PILIHAN = [
        ['Omzet', 'Lebih dari Rp2 miliar', 2000000000],
        ['Modal', 'Lebih dari Rp1 miliar', 1000000000],
    ];

    public function up(): void
    {
        foreach (self::PILIHAN as [$awalan]) {
            $indikatorId = DB::table('indikator')->where('nama', 'like', $awalan . '%')->value('id');
            if (!$indikatorId) {
                continue;
            }

            DB::table('pilihan_jawaban')
                ->where('indikator_id', $indikatorId)
                ->where('di_luar_batas_mikro', true)
                ->whereNotExists(fn ($q) => $q->from('detail_penilaian')->whereColumn('detail_penilaian.pilihan_id', 'pilihan_jawaban.id'))
                ->delete();
        }
    }

    public function down(): void
    {
        foreach (self::PILIHAN as [$awalan, $teks, $min]) {
            $indikatorId = DB::table('indikator')->where('nama', 'like', $awalan . '%')->value('id');
            if (!$indikatorId || DB::table('pilihan_jawaban')->where('indikator_id', $indikatorId)->where('di_luar_batas_mikro', true)->exists()) {
                continue;
            }

            DB::table('pilihan_jawaban')->insert([
                'indikator_id' => $indikatorId, 'teks' => $teks, 'contoh' => null,
                'nilai_min' => $min, 'nilai_max' => null, 'skor' => 3, 'di_luar_batas_mikro' => true,
                'urutan' => (int) DB::table('pilihan_jawaban')->where('indikator_id', $indikatorId)->max('urutan') + 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
};
