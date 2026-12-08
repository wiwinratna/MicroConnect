<?php

namespace App\Helpers;

use App\Models\Pembelian;
use App\Models\StokMutasi;
use Illuminate\Support\Collection;

/**
 * Rows for the purchase report (web, PDF, Excel). Besides material purchases
 * (Transaksi > Pembelian) it lists ready-made product purchases recorded through
 * Produk > Stok, so a trading business does not see an empty purchase report.
 * Display only: both kinds already post their own journals.
 */
class LaporanPembelian
{
    public const KET_PRODUK = 'Beli produk jadi (Produk > Stok)';

    /** @return Collection<int, object{tanggal:string, kode:string, supplier:?string, catatan:?string, items:array, total:float}> */
    public static function baris(int $umkmId, string $awal, string $akhir): Collection
    {
        $bahan = Pembelian::where('umkm_id', $umkmId)
            ->whereBetween('tanggal', [$awal, $akhir])
            ->with('details.bahan')
            ->get()
            ->map(fn ($p) => (object) [
                'tanggal'  => (string) $p->tanggal,
                'kode'     => $p->kode_pembelian,
                'supplier' => $p->supplier,
                'catatan'  => $p->catatan,
                'items'    => collect($p->details)->map(fn ($d) => ($d->bahan->nama_bahan ?? 'Item dihapus')
                    . ' (' . jumlah_satuan($d->qty, $d->bahan->satuan ?? null) . ')')->all(),
                'total'    => (float) $p->total,
            ]);

        $produk = StokMutasi::where('umkm_id', $umkmId)
            ->where('ref_tipe', 'pembelian_produk')
            ->whereBetween('tanggal', [$awal, $akhir])
            ->with('produk')
            ->get()
            ->map(fn ($m) => (object) [
                'tanggal'  => (string) $m->tanggal,
                'kode'     => 'Beli produk jadi',
                'supplier' => null,
                'catatan'  => self::KET_PRODUK,
                'items'    => [($m->produk->nama_produk ?? 'Item dihapus')
                    . ' (' . jumlah_satuan($m->qty, $m->produk->satuan ?? null) . ')'],
                'total'    => round((float) $m->qty * (float) $m->harga_unit, 2),
            ]);

        return $bahan->concat($produk)->sortBy('tanggal')->values();
    }

    /** "Timun (10 kg), Tomat (5 kg)" for one report row. */
    public static function teksItem(object $baris): string
    {
        return implode(', ', $baris->items);
    }
}
