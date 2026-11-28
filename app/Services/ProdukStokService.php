<?php

namespace App\Services;

use App\Models\JurnalUmum;
use App\Models\Produk;
use App\Models\StokMutasi;
use App\Models\Umkm;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Adds finished-goods stock directly, without production (owner decision 2026-11-29):
 *   beli      = goods bought ready to resell, paid in cash: Dr 115 Persediaan Produk Jadi, Cr 111 Kas;
 *   stok_awal = goods already on hand before using MINECT: Dr 115, Cr 311 Modal Pemilik.
 * Each addition is one stock movement; its journal points to that movement.
 */
class ProdukStokService
{
    public const JENIS = [
        'beli'      => ['pembelian_produk', '111', 'Kas', 'Beli produk jadi (tunai)'],
        'stok_awal' => ['stok_awal_produk', '311', 'Modal Pemilik', 'Stok awal produk'],
    ];

    public function __construct(private InventoryService $persediaan) {}

    public function tambah(Umkm $umkm, Produk $produk, string $jenis, string $tanggal, float $qty, float $hargaUnit, ?string $catatan = null): StokMutasi
    {
        if (!isset(self::JENIS[$jenis])) {
            throw new DomainException('Jenis penambahan stok tidak dikenal.');
        }
        if (!$produk->pakaiStokProduk($umkm)) {
            throw new DomainException("Produk '{$produk->nama_produk}' tidak memakai stok produk.");
        }
        if ($jenis === 'beli' && $produk->asal !== 'dibeli') {
            throw new DomainException('Pembelian langsung hanya untuk produk yang dibeli jadi. Produk buatan sendiri ditambah lewat Produksi.');
        }

        [$refTipe, $kodeLawan, $namaLawan, $judul] = self::JENIS[$jenis];

        return DB::transaction(function () use ($umkm, $produk, $tanggal, $qty, $hargaUnit, $catatan, $refTipe, $kodeLawan, $namaLawan, $judul) {
            $mutasi = StokMutasi::create([
                'umkm_id' => $umkm->id, 'produk_id' => $produk->id, 'tanggal' => $tanggal, 'jenis' => 'MASUK',
                'qty' => $qty, 'harga_unit' => $hargaUnit, 'ref_tipe' => $refTipe, 'ref_id' => 0,
            ]);
            $mutasi->update(['ref_id' => $mutasi->id]);
            $produk->update(['stok' => (float) $produk->stok + $qty]);

            $nilai = round($qty * $hargaUnit, 2);
            $ket = $judul . ': ' . $produk->nama_produk . ($catatan ? ' - ' . $catatan : '');
            $base = ['umkm_id' => $umkm->id, 'tanggal' => $tanggal, 'ref_tipe' => $refTipe, 'ref_id' => $mutasi->id];

            JurnalUmum::create($base + ['kode_akun' => '115', 'nama_akun' => $this->namaAkun($umkm, '115', 'Persediaan Produk Jadi'),
                'debit' => $nilai, 'kredit' => 0, 'keterangan' => $ket]);
            JurnalUmum::create($base + ['kode_akun' => $kodeLawan, 'nama_akun' => $this->namaAkun($umkm, $kodeLawan, $namaLawan),
                'debit' => 0, 'kredit' => $nilai, 'keterangan' => $ket]);

            return $mutasi;
        });
    }

    /** Cancels an addition while that many units are still in stock. */
    public function batal(Umkm $umkm, Produk $produk, StokMutasi $mutasi): void
    {
        $refTipe = array_column(self::JENIS, 0);
        abort_unless($mutasi->umkm_id === $umkm->id && $mutasi->produk_id === $produk->id && in_array($mutasi->ref_tipe, $refTipe, true), 404);

        if ($this->persediaan->getStok($umkm->id, 'produk', $produk->id) < (float) $mutasi->qty) {
            throw new DomainException('Penambahan stok ini tidak bisa dibatalkan karena barangnya sudah terjual.');
        }

        DB::transaction(function () use ($umkm, $produk, $mutasi) {
            JurnalUmum::where('umkm_id', $umkm->id)->where('ref_tipe', $mutasi->ref_tipe)->where('ref_id', $mutasi->id)->delete();
            $produk->update(['stok' => max(0, (float) $produk->stok - (float) $mutasi->qty)]);
            $mutasi->delete();
        });
    }

    /** Account name from the UMKM's chart of accounts, or the default. */
    private function namaAkun(Umkm $umkm, string $kode, string $bawaan): string
    {
        return DB::table('coa')->where('umkm_id', $umkm->id)->where('kode_akun', $kode)->value('nama_akun') ?? $bawaan;
    }
}
