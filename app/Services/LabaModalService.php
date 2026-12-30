<?php

namespace App\Services;

use App\Models\BahanBaku;
use App\Models\JurnalUmum;
use App\Models\StokMutasi;
use App\Models\Umkm;
use Illuminate\Support\Collection;

/**
 * Satu-satunya tempat menghitung Laba Rugi dan Perubahan Modal. Dipakai halaman Laporan,
 * ekspor PDF, dan isian modal pada penilaian ulang.
 *
 * Pembagian akun (disetujui pemilik, 2026-11-26):
 *  - Pendapatan : 4xx
 *  - Beban      : 503-508 dan 6xx
 *  - HPP        : akun 5xx selainnya (501 HPP, 502 Beban Bahan Baku, 510 Pembelian)
 *  - Modal      : 3xx; Prive = 312 (dan 32x)
 */
class LabaModalService
{
    private const BEBAN_5XX = ['503', '504', '505', '506', '507', '508'];

    /** Tanggal yang pasti mendahului semua transaksi, untuk hitungan kumulatif. */
    public const SEJAK_AWAL = '1900-01-01';

    public function __construct(private InventoryService $persediaan)
    {
    }

    /** Laba rugi untuk rentang tanggal (Y-m-d, inklusif). */
    public function labaRugi(Umkm $umkm, string $awal, string $akhir): array
    {
        $jurnal = JurnalUmum::where('umkm_id', $umkm->id)
            ->whereBetween('tanggal', [$awal, $akhir])
            ->get();

        $pendapatan = $jurnal->filter(fn ($j) => str_starts_with($j->kode_akun, '4'));
        $beban      = $jurnal->filter(fn ($j) => $this->beban($j->kode_akun));
        $hpp        = $jurnal->filter(
            fn ($j) => str_starts_with($j->kode_akun, '5') && !$this->beban($j->kode_akun)
        );

        $totalPendapatan = (float) ($pendapatan->sum('kredit') - $pendapatan->sum('debit'));
        $totalBeban      = $this->saldoDebit($beban);

        $isPeriodik = strtoupper($umkm->recording_method ?? 'PERIODIK') === 'PERIODIK';
        $persediaanAwal = $persediaanAkhir = $totalPembelianBulanIni = $saldoAwalBahan = $bahanLangsung = $biayaProduksiLain = $pembelianProdukJadi = 0.0;

        if ($isPeriodik) {
            $sebelum = date('Y-m-d', strtotime($awal . ' -1 day'));
            $persediaanAwal  = $this->nilaiPersediaan($umkm, $sebelum);
            $persediaanAkhir = $this->nilaiPersediaan($umkm, $akhir);

            $totalPembelianBulanIni = $this->saldoDebit($hpp->where('kode_akun', '510'));
            $bahanLangsung          = $this->saldoDebit($hpp->where('kode_akun', '502'));
            // Saldo awal bahan yang dicatat pada periode ini ikut menjadi bahan tersedia.
            $saldoAwalBahan = (float) StokMutasi::where('umkm_id', $umkm->id)
                ->whereNotNull('bahan_id')
                ->where('ref_tipe', 'saldo_awal')
                ->whereBetween('tanggal', [$awal, $akhir])
                ->get()
                ->sum(fn ($m) => (float) $m->qty * (float) $m->harga_unit);

            // Other production costs (wages, gas) become part of finished goods (2026-11-29).
            $biayaProduksiLain = (float) \App\Models\Produksi::where('umkm_id', $umkm->id)
                ->whereBetween('tanggal', [$awal, $akhir])->sum('biaya_lain');

            // Finished goods bought ready or recorded as opening stock in this period (2026-11-29);
            // 'pembelian' = product lines of the purchase form (2026-12-09), journaled to 115.
            $pembelianProdukJadi = (float) StokMutasi::where('umkm_id', $umkm->id)
                ->whereNotNull('produk_id')
                ->whereIn('ref_tipe', ['pembelian_produk', 'stok_awal_produk', 'pembelian'])
                ->whereBetween('tanggal', [$awal, $akhir])
                ->get()
                ->sum(fn ($m) => (float) $m->qty * (float) $m->harga_unit);

            $totalHpp = $persediaanAwal + $totalPembelianBulanIni + $saldoAwalBahan
                + $bahanLangsung + $biayaProduksiLain + $pembelianProdukJadi - $persediaanAkhir;
        } else {
            $totalHpp = $this->saldoDebit($hpp);
        }

        $labaKotor = $totalPendapatan - $totalHpp;

        $bebanDetail = $beban->sortBy('kode_akun')->groupBy('kode_akun')->map(fn ($g) => [
            'nama'  => $g->first()->nama_akun,
            'total' => $this->saldoDebit($g),
        ]);

        $labaBersih = $labaKotor - $totalBeban;

        return compact(
            'pendapatan', 'totalPendapatan', 'hpp', 'totalHpp', 'labaKotor',
            'isPeriodik', 'persediaanAwal', 'persediaanAkhir', 'totalPembelianBulanIni',
            'saldoAwalBahan', 'bahanLangsung', 'biayaProduksiLain', 'pembelianProdukJadi', 'beban', 'bebanDetail', 'totalBeban', 'labaBersih'
        );
    }

    /**
     * Modal akhir = modal awal + setoran modal + laba bersih - prive.
     *
     * @return array{modalAwal:float, setoranModal:float, labaBersih:float, prive:float, modalAkhir:float}
     */
    public function perubahanModal(Umkm $umkm, string $awal, string $akhir): array
    {
        $sebelum = date('Y-m-d', strtotime($awal . ' -1 day'));

        // Modal awal: seluruh akun modal sebelumnya ditambah laba/rugi yang terkumpul.
        $modalAwal = (float) $this->jurnalModal($umkm)->where('tanggal', '<', $awal)->get()
            ->sum(fn ($j) => $j->kredit - $j->debit)
            + $this->labaRugi($umkm, self::SEJAK_AWAL, $sebelum)['labaBersih'];

        [$barisPrive, $barisSetoran] = $this->jurnalModal($umkm)
            ->whereBetween('tanggal', [$awal, $akhir])->get()
            ->partition(fn ($j) => str_starts_with($j->kode_akun, '312') || str_starts_with($j->kode_akun, '32'));

        $setoranModal = (float) ($barisSetoran->sum('kredit') - $barisSetoran->sum('debit'));
        $prive        = $this->saldoDebit($barisPrive);
        $labaBersih   = $this->labaRugi($umkm, $awal, $akhir)['labaBersih'];
        $modalAkhir   = $modalAwal + $setoranModal + $labaBersih - $prive;

        return compact('modalAwal', 'setoranModal', 'labaBersih', 'prive', 'modalAkhir');
    }

    /** Modal akhir per tanggal tertentu, dihitung sejak transaksi pertama. */
    public function modalPer(Umkm $umkm, string $tanggal): float
    {
        return $this->perubahanModal($umkm, self::SEJAK_AWAL, $tanggal)['modalAkhir'];
    }

    private function jurnalModal(Umkm $umkm)
    {
        return JurnalUmum::where('umkm_id', $umkm->id)->where('kode_akun', 'like', '3%');
    }

    private function beban(string $kode): bool
    {
        return str_starts_with($kode, '6') || in_array($kode, self::BEBAN_5XX, true);
    }

    private function saldoDebit(Collection $baris): float
    {
        return (float) ($baris->sum('debit') - $baris->sum('kredit'));
    }

    /**
     * Stock value on a date from the stock ledger, split into materials and finished goods.
     * Also used by the balance sheet for the periodic method.
     *
     * @return array{bahan: float, produk: float}
     */
    public function persediaanPer(Umkm $umkm, string $sampai): array
    {
        $barang = collect($this->persediaanPerBarang($umkm, $sampai))->groupBy('jenis');
        $bahan  = (float) $barang->get('bahan', collect())->sum('nilai');
        $produk = (float) $barang->get('produk', collect())->sum('nilai');

        return ['bahan' => $bahan, 'produk' => $produk];
    }

    /**
     * Stock value and quantity of every material and product on a date.
     *
     * @return list<array{jenis:string, nama:string, satuan:?string, qty:float, nilai:float}>
     */
    public function persediaanPerBarang(Umkm $umkm, string $sampai): array
    {
        $hasil = [];
        $tambah = function (string $jenis, int $id, string $nama, ?string $satuan) use ($umkm, $sampai, &$hasil) {
            $kartu = $this->persediaan->buildLedger($umkm, $jenis, $id, $sampai);
            $hasil[] = [
                'jenis' => $jenis, 'nama' => $nama, 'satuan' => $satuan,
                'qty' => (float) $kartu['totalSaldoQty'], 'nilai' => (float) $kartu['totalSaldoNilai'],
            ];
        };

        foreach (BahanBaku::where('umkm_id', $umkm->id)->get() as $b) {
            $tambah('bahan', $b->id, $b->nama_bahan, $b->satuan);
        }

        $produkIds = StokMutasi::where('umkm_id', $umkm->id)->whereNotNull('produk_id')->distinct()->pluck('produk_id');
        $produk = \App\Models\Produk::whereIn('id', $produkIds)->get()->keyBy('id');
        foreach ($produkIds as $id) {
            $tambah('produk', (int) $id, $produk[$id]->nama_produk ?? 'Produk', $produk[$id]->satuan ?? null);
        }

        return $hasil;
    }

    /** Value of materials plus finished goods (from production) in stock on a date. */
    private function nilaiPersediaan(Umkm $umkm, string $sampai): float
    {
        return array_sum($this->persediaanPer($umkm, $sampai));
    }
}
