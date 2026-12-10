<?php

namespace App\Services;

use App\Models\OpsiPendampingan;
use App\Models\PenilaianLevel;
use App\Models\UmkmLevel;
use Illuminate\Support\Collection;

/**
 * Rule-based mentoring recommendation after a re-assessment (decision support, not AI).
 * Field supervisor guidance 2026-12-10: measure how far the business dropped, then suggest
 * mentoring that fits. Only a suggestion: Admin edits it and the UMKM chooses (BR-16).
 *
 * Points: level down 1 step +2, 2 steps +4; omzet answer in a lower bracket +2; omzet from
 * the books down more than 30% +1; stagnant (same level, score not higher) +1; stagnant in
 * the previous re-assessment too +1. A level going up means no mentoring is needed.
 * Total 0 = tidak, 1-2 = ringan, 3-4 = sedang, 5+ = berat.
 */
class RekomendasiPendampinganService
{
    public const POIN_TURUN_1 = 2;
    public const POIN_TURUN_2 = 4;
    public const POIN_OMZET_KELOMPOK = 2;
    public const POIN_OMZET_PERSEN = 1;
    public const POIN_STAGNAN = 1;
    public const POIN_STAGNAN_BERTURUT = 1;
    public const BATAS_OMZET_TURUN = 0.30;

    /** Lowest total points for each level of need, highest first. */
    public const BATAS_TINGKAT = ['berat' => 5, 'sedang' => 3, 'ringan' => 1];

    private const URUTAN_TINGKAT = ['tidak' => 0, 'ringan' => 1, 'sedang' => 2, 'berat' => 3];

    public function __construct(private DataSistemService $sistem) {}

    /**
     * @param UmkmLevel|null $levelSaatIni the UMKM level before Admin decides
     * @return array{tingkat: string, poin: int, faktor: list<array{label: string, poin: int}>}
     */
    public function hitung(PenilaianLevel $penilaian, ?UmkmLevel $levelSaatIni): array
    {
        $penilaian->loadMissing(['detail.indikator', 'levelRekomendasi']);
        $rekomendasi = $penilaian->levelRekomendasi;

        if (!$levelSaatIni || !$rekomendasi) {
            return $this->hasil([]);
        }

        $selisih = $levelSaatIni->urutan - $rekomendasi->urutan;

        if ($selisih < 0) {
            return ['tingkat' => 'tidak', 'poin' => 0, 'faktor' => [['label' => 'Level naik', 'poin' => 0]]];
        }

        $lalu = $this->sebelumnya($penilaian);
        $faktor = [];

        if ($selisih >= 2) {
            $faktor[] = ['label' => "Level turun {$selisih} tingkat", 'poin' => self::POIN_TURUN_2];
        } elseif ($selisih === 1) {
            $faktor[] = ['label' => 'Level turun 1 tingkat', 'poin' => self::POIN_TURUN_1];
        }

        if ($lalu) {
            $skorKini = $this->skorOmzet($penilaian);
            $skorLalu = $this->skorOmzet($lalu);

            if ($skorKini !== null && $skorLalu !== null && $skorKini < $skorLalu) {
                $faktor[] = ['label' => 'Pilihan omzet turun ke kelompok lebih rendah', 'poin' => self::POIN_OMZET_KELOMPOK];
            }

            $omzetKini = $penilaian->data_sistem['omzet']['nilai'] ?? null;
            $omzetLalu = $lalu->data_sistem['omzet']['nilai'] ?? null;

            if ($omzetKini !== null && $omzetLalu !== null && (float) $omzetLalu > 0) {
                $turun = ((float) $omzetLalu - (float) $omzetKini) / (float) $omzetLalu;

                if ($turun > self::BATAS_OMZET_TURUN) {
                    $faktor[] = ['label' => 'Omzet pembukuan turun ' . round($turun * 100) . '%', 'poin' => self::POIN_OMZET_PERSEN];
                }
            }
        }

        $stagnan = $selisih === 0 && (!$lalu || $penilaian->total_skor <= $lalu->total_skor);

        if ($stagnan) {
            $faktor[] = ['label' => 'Stagnan: level tetap dan skor tidak naik', 'poin' => self::POIN_STAGNAN];

            if ($lalu && $lalu->jenis === 'ulang' && $lalu->arah_rekomendasi === 'tetap') {
                $faktor[] = ['label' => 'Stagnan juga pada penilaian sebelumnya', 'poin' => self::POIN_STAGNAN_BERTURUT];
            }
        }

        return $this->hasil($faktor);
    }

    /** Stored result, or computed now for re-assessments sent before this feature existed. */
    public function untuk(PenilaianLevel $penilaian): array
    {
        if ($penilaian->tingkat_pendampingan !== null) {
            $faktor = $penilaian->rincian_pendampingan['faktor'] ?? [];

            return [
                'tingkat' => $penilaian->tingkat_pendampingan,
                'poin'    => (int) ($penilaian->rincian_pendampingan['poin'] ?? array_sum(array_column($faktor, 'poin'))),
                'faktor'  => $faktor,
            ];
        }

        return $this->hitung($penilaian, $penilaian->umkm?->level);
    }

    /** Core options recommended for a level of need: every active 'inti' option at or below it. */
    public function opsiDisarankan(string $tingkat): Collection
    {
        $nilai = self::URUTAN_TINGKAT[$tingkat] ?? 0;

        return OpsiPendampingan::aktif()->where('kelompok', 'inti')->get()
            ->filter(fn (OpsiPendampingan $o) => $nilai > 0 && (self::URUTAN_TINGKAT[$o->tingkat_minimal ?? 'berat'] ?? 3) <= $nilai)
            ->values();
    }

    /** Ids pre-checked on the Admin form: recommended core options plus optional ones when any help is needed. */
    public function idTercentang(string $tingkat): array
    {
        if ($tingkat === 'tidak') {
            return [];
        }

        return $this->opsiDisarankan($tingkat)->pluck('id')
            ->merge(OpsiPendampingan::aktif()->where('kelompok', 'opsional')->pluck('id'))
            ->map(fn ($id) => (int) $id)->all();
    }

    /** The UMKM's latest assessment before this one (initial or re-assessment). */
    public function sebelumnya(PenilaianLevel $penilaian): ?PenilaianLevel
    {
        return PenilaianLevel::with('detail.indikator')
            ->where('umkm_id', $penilaian->umkm_id)
            ->where('id', '<', $penilaian->id)
            ->orderByDesc('id')->first();
    }

    private function skorOmzet(PenilaianLevel $penilaian): ?int
    {
        $detail = $penilaian->detail->first(fn ($d) => $d->indikator && $this->sistem->jenisSistem($d->indikator) === 'omzet');

        return $detail ? (int) $detail->skor : null;
    }

    private function hasil(array $faktor): array
    {
        $poin = array_sum(array_column($faktor, 'poin'));
        $tingkat = 'tidak';

        foreach (self::BATAS_TINGKAT as $nama => $minimal) {
            if ($poin >= $minimal) {
                $tingkat = $nama;
                break;
            }
        }

        return ['tingkat' => $tingkat, 'poin' => $poin, 'faktor' => $faktor];
    }
}
