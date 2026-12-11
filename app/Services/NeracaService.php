<?php

namespace App\Services;

use App\Models\Coa;
use App\Models\JurnalUmum;
use App\Models\Umkm;
use Illuminate\Support\Collection;

/**
 * Balance sheet (Laporan Posisi Keuangan, SAK EMKM) on a date, for Level 3 (owner decision
 * 2026-12-11, book Table 3.6).
 *
 *  - Assets      : 1xx journal balances (debit - credit); 11x current, the rest non-current.
 *  - Liabilities : 2xx journal balances (credit - debit); 21x current, the rest long-term.
 *  - Equity      : closing equity from LabaModalService, so it equals the Perubahan Modal
 *                  report; shown as owner's capital (deposits less drawings) plus retained profit.
 *  - Periodic method: purchases go to 510, so inventory accounts 114/115 do not hold the real
 *    stock; their value comes from the stock ledger, as Laba Rugi does for closing inventory.
 */
class NeracaService
{
    private const AKUN_PERSEDIAAN = ['114' => 'bahan', '115' => 'produk'];

    /** Below this absolute amount (rupiah) a balance counts as zero. */
    private const NOL = 0.5;

    public function __construct(private LabaModalService $labaModal)
    {
    }

    public function hitung(Umkm $umkm, string $tanggal): array
    {
        $isPeriodik = strtoupper($umkm->recording_method ?? 'PERIODIK') === 'PERIODIK';
        $saldo = $this->saldoAkun($umkm, $tanggal);
        $nama = Coa::where('umkm_id', $umkm->id)->pluck('nama_akun', 'kode_akun');

        $aset = $saldo->filter(fn ($s) => str_starts_with($s->kode_akun, '1'))
            ->mapWithKeys(fn ($s) => [$s->kode_akun => (float) $s->debit - (float) $s->kredit]);

        if ($isPeriodik) {
            $stok = $this->labaModal->persediaanPer($umkm, $tanggal);
            foreach (self::AKUN_PERSEDIAAN as $kode => $jenis) {
                $aset[$kode] = $stok[$jenis];
            }
        }

        $utang = $saldo->filter(fn ($s) => str_starts_with($s->kode_akun, '2'))
            ->mapWithKeys(fn ($s) => [$s->kode_akun => (float) $s->kredit - (float) $s->debit]);

        $baris = fn (Collection $akun, string $awalan, bool $cocok) => $akun
            ->filter(fn ($nilai, $kode) => abs($nilai) >= self::NOL && str_starts_with((string) $kode, $awalan) === $cocok)
            ->sortKeys()
            ->map(fn ($nilai, $kode) => [
                'kode' => (string) $kode,
                'nama' => $nama[$kode] ?? $saldo->firstWhere('kode_akun', (string) $kode)?->nama_akun ?? "Akun {$kode}",
                'saldo' => $nilai,
            ])->values()->all();

        $asetLancar      = $baris($aset, '11', true);
        $asetTidakLancar = $baris($aset, '11', false);
        $utangPendek     = $baris($utang, '21', true);
        $utangPanjang    = $baris($utang, '21', false);

        $totalAset  = array_sum(array_column(array_merge($asetLancar, $asetTidakLancar), 'saldo'));
        $totalUtang = array_sum(array_column(array_merge($utangPendek, $utangPanjang), 'saldo'));

        $labaDitahan  = $this->labaModal->labaRugi($umkm, LabaModalService::SEJAK_AWAL, $tanggal)['labaBersih'];
        $totalModal   = $this->labaModal->modalPer($umkm, $tanggal);
        $modalPemilik = $totalModal - $labaDitahan;

        $totalUtangModal = $totalUtang + $totalModal;
        $selisih = round($totalAset - $totalUtangModal, 2);

        return [
            'tanggal' => $tanggal,
            'isPeriodik' => $isPeriodik,
            'asetLancar' => $asetLancar,
            'asetTidakLancar' => $asetTidakLancar,
            'totalAset' => $totalAset,
            'utangPendek' => $utangPendek,
            'utangPanjang' => $utangPanjang,
            'totalUtang' => $totalUtang,
            'modalPemilik' => $modalPemilik,
            'labaDitahan' => $labaDitahan,
            'totalModal' => $totalModal,
            'totalUtangModal' => $totalUtangModal,
            'selisih' => $selisih,
            'seimbang' => abs($selisih) < self::NOL,
        ];
    }

    /** Debit and credit totals per 1xx/2xx account up to the date (inclusive). */
    private function saldoAkun(Umkm $umkm, string $tanggal): Collection
    {
        return JurnalUmum::where('umkm_id', $umkm->id)
            ->where('tanggal', '<=', $tanggal)
            ->where(fn ($q) => $q->where('kode_akun', 'like', '1%')->orWhere('kode_akun', 'like', '2%'))
            ->selectRaw('kode_akun, MAX(nama_akun) as nama_akun, SUM(debit) as debit, SUM(kredit) as kredit')
            ->groupBy('kode_akun')
            ->get();
    }
}
