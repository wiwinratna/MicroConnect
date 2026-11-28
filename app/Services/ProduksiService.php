<?php

namespace App\Services;

use App\Helpers\UnitConverter;
use App\Models\BahanBaku;
use App\Models\JurnalUmum;
use App\Models\Produk;
use App\Models\Produksi;
use App\Models\ProduksiDetail;
use App\Models\StokMutasi;
use App\Models\Umkm;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Production (owner decision 2026-11-29): materials leave stock by the product recipe,
 * finished goods enter stock. Cost of the finished goods = value of the materials used
 * (FIFO / LIFO / Average, like sales) + other costs typed by the owner (wages, gas,
 * electricity), shared over the products in proportion to their material value.
 * Journal: Dr 115 Persediaan Produk Jadi, Cr 114 Persediaan Bahan, Cr 111 Kas.
 */
class ProduksiService
{
    public function __construct(
        private InventoryService $persediaan,
        private AccountingService $akuntansi,
    ) {}

    /**
     * @param array<int, array{produk_id: int, qty: float}> $baris
     */
    public function catat(Umkm $umkm, string $tanggal, array $baris, float $biayaLain = 0, ?string $catatan = null): Produksi
    {
        $baris = array_values(array_filter($baris, fn ($b) => !empty($b['produk_id']) && (float) $b['qty'] > 0));
        if ($baris === []) {
            throw new DomainException('Isi minimal satu produk dan jumlah hasilnya.');
        }

        return DB::transaction(function () use ($umkm, $tanggal, $baris, $biayaLain, $catatan) {
            $produksi = Produksi::create([
                'umkm_id' => $umkm->id, 'kode_produksi' => Produksi::generateKode(),
                'tanggal' => $tanggal, 'catatan' => $catatan,
            ]);

            // 1) Materials out, product by product, valued with the UMKM's inventory method.
            $hasil = [];
            foreach ($baris as $b) {
                $produk = Produk::where('umkm_id', $umkm->id)->with('komposisi.bahan')->lockForUpdate()->findOrFail($b['produk_id']);
                if ($produk->asal !== 'dibuat') {
                    throw new DomainException("Produk '{$produk->nama_produk}' bukan produk buatan sendiri, jadi tidak diproduksi.");
                }
                if ($produk->komposisi->isEmpty()) {
                    throw new DomainException("Produk '{$produk->nama_produk}' belum punya resep bahan. Atur resepnya dulu di menu Produk.");
                }
                $hasil[] = ['produk' => $produk, 'qty' => (float) $b['qty'], 'nilai' => $this->keluarkanBahan($umkm, $produksi, $produk, (float) $b['qty'])];
            }

            // 2) Other costs shared by material value (or by quantity when materials cost nothing).
            $nilaiBahan = array_sum(array_column($hasil, 'nilai'));
            $dasar = $nilaiBahan > 0 ? 'nilai' : 'qty';
            $totalDasar = array_sum(array_column($hasil, $dasar));

            foreach ($hasil as $h) {
                $porsiBiaya = $totalDasar > 0 ? $biayaLain * $h[$dasar] / $totalDasar : 0;
                $hppTotal = $h['nilai'] + $porsiBiaya;
                $hppUnit = $hppTotal / $h['qty'];

                $detail = ProduksiDetail::create([
                    'produksi_id' => $produksi->id, 'produk_id' => $h['produk']->id,
                    'qty_produksi' => $h['qty'], 'qty_hasil' => $h['qty'],
                    'hpp_per_unit' => round($hppUnit, 2), 'hpp_total' => round($hppTotal, 2),
                ]);

                // 3) Finished goods in at their production cost.
                StokMutasi::create([
                    'umkm_id' => $umkm->id, 'produk_id' => $h['produk']->id, 'tanggal' => $tanggal,
                    'jenis' => 'MASUK', 'qty' => $h['qty'], 'harga_unit' => $hppUnit,
                    'ref_tipe' => 'produksi', 'ref_id' => $produksi->id, 'ref_detail_id' => $detail->id,
                ]);
                $h['produk']->update(['stok' => (float) $h['produk']->stok + $h['qty']]);
            }

            $produksi->update(['nilai_bahan' => round($nilaiBahan, 2), 'biaya_lain' => round($biayaLain, 2)]);
            $this->akuntansi->jurnalProduksi($umkm, $produksi, round($nilaiBahan, 2), round($biayaLain, 2));

            return $produksi;
        });
    }

    /** Cancel a production: allowed only while its finished goods are still in stock. */
    public function batal(Umkm $umkm, Produksi $produksi): void
    {
        abort_unless($produksi->umkm_id === $umkm->id, 404);

        DB::transaction(function () use ($umkm, $produksi) {
            foreach ($produksi->details as $d) {
                $stok = $this->persediaan->getStok($umkm->id, 'produk', $d->produk_id);
                if ($stok < (float) $d->qty_hasil) {
                    throw new DomainException('Produksi ini tidak bisa dibatalkan karena hasilnya sudah terjual.');
                }
            }

            $mutasi = StokMutasi::where('umkm_id', $umkm->id)->where('ref_tipe', 'produksi')->where('ref_id', $produksi->id)->get();
            foreach ($mutasi as $m) {
                if ($m->bahan_id) {
                    BahanBaku::whereKey($m->bahan_id)->increment('stok_awal', (float) $m->qty);
                } elseif ($m->produk_id) {
                    Produk::whereKey($m->produk_id)->decrement('stok', (float) $m->qty);
                }
            }

            StokMutasi::where('umkm_id', $umkm->id)->where('ref_tipe', 'produksi')->where('ref_id', $produksi->id)->delete();
            JurnalUmum::where('umkm_id', $umkm->id)->where('ref_tipe', 'produksi')->where('ref_id', $produksi->id)->delete();
            $produksi->details()->delete();
            $produksi->delete();
        });
    }

    /** Takes the recipe materials for $qty products out of stock; returns their value. */
    private function keluarkanBahan(Umkm $umkm, Produksi $produksi, Produk $produk, float $qty): float
    {
        $nilai = 0.0;

        foreach ($produk->komposisi as $resep) {
            $bahan = $resep->bahan;
            if (!$bahan) {
                continue;
            }

            $satuanResep = $resep->satuan ?? $bahan->satuan;
            $qtyPerUnit = UnitConverter::isCompatible($satuanResep, $bahan->satuan)
                ? UnitConverter::convert((float) $resep->qty, $satuanResep, $bahan->satuan)
                : (float) $resep->qty;
            $qtyKeluar = $qtyPerUnit * $qty;

            $bahanTerkunci = BahanBaku::where('umkm_id', $umkm->id)->lockForUpdate()->findOrFail($bahan->id);
            $stok = $this->persediaan->getStok($umkm->id, 'bahan', $bahanTerkunci->id);
            if ($stok < $qtyKeluar) {
                throw new DomainException(sprintf(
                    "Stok bahan '%s' tidak cukup untuk memproduksi %s %s. Dibutuhkan %s %s, tersedia %s.",
                    $bahanTerkunci->nama_bahan, format_angka($qty), $produk->nama_produk,
                    format_angka($qtyKeluar), $bahanTerkunci->satuan, format_angka($stok)
                ));
            }

            $hpp = $this->persediaan->hitungHpp($umkm, 'bahan', $bahanTerkunci->id, $qtyKeluar);
            $nilai += $hpp;

            StokMutasi::create([
                'umkm_id' => $umkm->id, 'bahan_id' => $bahanTerkunci->id, 'tanggal' => $produksi->tanggal,
                'jenis' => 'KELUAR', 'qty' => $qtyKeluar, 'harga_unit' => $qtyKeluar > 0 ? $hpp / $qtyKeluar : 0,
                'ref_tipe' => 'produksi', 'ref_id' => $produksi->id,
            ]);
            $bahanTerkunci->update(['stok_awal' => max(0, (float) ($bahanTerkunci->stok_awal ?? 0) - $qtyKeluar)]);
        }

        return $nilai;
    }
}
