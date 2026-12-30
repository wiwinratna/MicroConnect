<?php

namespace App\Services;

use App\Models\Piutang;
use App\Models\Umkm;

/**
 * Lines under the numbered notes of the CaLK (FR-41). The lines of every note add up to the
 * amount in Neraca or Laba Rugi; what cannot be traced to a customer or item gets its own line.
 */
class CalkRincianService
{
    /** Longer lists show the largest lines and one line for the rest. */
    private const MAKS_BARIS = 10;

    private const NOL = 0.5;

    public function __construct(private LabaModalService $labaModal)
    {
    }

    /** What each customer still owes on the date. */
    public function piutang(Umkm $umkm, string $tanggal, float $total): array
    {
        $baris = Piutang::where('umkm_id', $umkm->id)->whereDate('tanggal', '<=', $tanggal)
            ->with('pelanggan')
            ->withSum(['pembayaran as dibayar' => fn ($q) => $q->whereDate('tanggal_bayar', '<=', $tanggal)], 'jumlah_bayar')
            ->get()
            ->groupBy('pelanggan_id')
            ->map(fn ($p) => $this->baris(
                $p->first()->pelanggan?->nama_pelanggan ?? 'Pelanggan',
                $p->sum(fn ($x) => (float) $x->nominal_awal - (float) $x->dibayar)
            ))->values()->all();

        return $this->lengkapi($baris, $total, 'Piutang lain', 'Pelanggan lain');
    }

    /** Value of each material and product in stock on the date. */
    public function persediaan(Umkm $umkm, string $tanggal, float $total): array
    {
        $baris = array_map(
            fn ($b) => $this->baris($b['nama'] . ' (' . jumlah_satuan($b['qty'], $b['satuan']) . ')', $b['nilai']),
            $this->labaModal->persediaanPerBarang($umkm, $tanggal)
        );

        return $this->lengkapi($baris, $total, 'Selisih dengan pembukuan', 'Barang lain');
    }

    /** How the cost of goods sold was calculated. */
    public function hpp(array $lr): array
    {
        if (!$lr['isPeriodik']) {
            return $lr['hpp']->sortBy('kode_akun')->groupBy('kode_akun')
                ->map(fn ($g) => $this->baris($g->first()->nama_akun, $g->sum('debit') - $g->sum('kredit')))
                ->values()->all();
        }

        return $this->terisi([
            $this->baris('Persediaan awal', $lr['persediaanAwal']),
            $this->baris('Pembelian bahan', $lr['totalPembelianBulanIni']),
            $this->baris('Saldo awal bahan', $lr['saldoAwalBahan']),
            $this->baris('Beban bahan baku', $lr['bahanLangsung']),
            $this->baris('Pembelian atau stok awal produk jadi', $lr['pembelianProdukJadi']),
            $this->baris('Biaya produksi lain', $lr['biayaProduksiLain']),
            $this->baris('Persediaan akhir', -$lr['persediaanAkhir']),
        ]);
    }

    public function pendapatan(array $lr): array
    {
        return $lr['pendapatan']->sortBy('kode_akun')->groupBy('kode_akun')
            ->map(fn ($g) => $this->baris($g->first()->nama_akun, $g->sum('kredit') - $g->sum('debit')))
            ->values()->all();
    }

    public function beban(array $lr): array
    {
        return collect($lr['bebanDetail'])->map(fn ($b) => $this->baris($b['nama'], $b['total']))->values()->all();
    }

    private function baris(string $nama, float $saldo): array
    {
        return ['nama' => $nama, 'saldo' => $saldo];
    }

    private function terisi(array $baris): array
    {
        return array_values(array_filter($baris, fn ($b) => abs($b['saldo']) >= self::NOL));
    }

    /** Largest lines first, the rest in one line, and a line for any difference with the books. */
    private function lengkapi(array $baris, float $total, string $namaSelisih, string $namaLain): array
    {
        $baris = $this->terisi($baris);
        $selisih = $total - array_sum(array_column($baris, 'saldo'));
        usort($baris, fn ($a, $b) => $b['saldo'] <=> $a['saldo']);

        if (count($baris) > self::MAKS_BARIS) {
            $lain = array_splice($baris, self::MAKS_BARIS - 1);
            $baris[] = $this->baris($namaLain . ' (' . count($lain) . ')', array_sum(array_column($lain, 'saldo')));
        }

        return array_merge($baris, $this->terisi([$this->baris($namaSelisih, $selisih)]));
    }
}
