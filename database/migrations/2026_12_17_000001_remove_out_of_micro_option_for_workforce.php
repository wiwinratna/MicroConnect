<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Owner decision 2026-12-17: every indicator has three options, so the workforce option above
 * the micro limit (> 4 people) is removed, like omzet and modal on 2026-12-09. An option that was
 * already chosen is kept, so assessment history stays intact (BR-04). The flag column stays:
 * Admin can still mark an option as outside the micro limit (BR-11).
 */
return new class extends Migration
{
    private const TEKS = 'Lebih dari 4 orang';

    public function up(): void
    {
        $indikatorId = $this->indikatorId();
        if (!$indikatorId) {
            return;
        }

        DB::table('pilihan_jawaban')
            ->where('indikator_id', $indikatorId)
            ->where('teks', self::TEKS)
            ->where('di_luar_batas_mikro', true)
            ->whereNotExists(fn ($q) => $q->from('detail_penilaian')->whereColumn('detail_penilaian.pilihan_id', 'pilihan_jawaban.id'))
            ->delete();
    }

    public function down(): void
    {
        $indikatorId = $this->indikatorId();
        if (!$indikatorId || DB::table('pilihan_jawaban')->where('indikator_id', $indikatorId)->where('teks', self::TEKS)->exists()) {
            return;
        }

        DB::table('pilihan_jawaban')->insert([
            'indikator_id' => $indikatorId, 'teks' => self::TEKS, 'contoh' => null,
            'nilai_min' => 5, 'nilai_max' => null, 'skor' => 3, 'di_luar_batas_mikro' => true,
            'urutan' => (int) DB::table('pilihan_jawaban')->where('indikator_id', $indikatorId)->max('urutan') + 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function indikatorId(): ?int
    {
        return DB::table('indikator')->where('nama', 'like', 'Jumlah tenaga kerja%')->value('id');
    }
};
