<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Produk extends Model
{
    use HasFactory;

    // karena nama tabelmu "produk" (bukan "produks")
    protected $table = 'produk';

    protected $fillable = [
        'umkm_id',
        'kode_produk',
        'nama_produk',
        'kategori',
        'satuan',
        'asal',
        'harga_jual',
        'aktif',
        'keterangan',
        'stok',
        'harga_pokok',
        'foto_path',
    ];

    public function umkm()
    {
        return $this->belongsTo(Umkm::class);
    }

    public static function generateKode(): string
    {
        $last = self::orderByDesc('id')->first();
        $num  = $last ? (int) substr($last->kode_produk, -5) : 0;

        return 'PRD-' . str_pad($num + 1, 5, '0', STR_PAD_LEFT);
    }

    public function komposisi()
    {
        return $this->hasMany(ProdukBahan::class, 'produk_id');
    }

    /** Product origin labels (owner decision 2026-11-29). */
    public const ASAL = [
        'dibuat'  => 'Dibuat sendiri / pakai bahan (ada resep)',
        'dibeli'  => 'Dibeli jadi, lalu dijual lagi',
        'layanan' => 'Layanan atau tanpa stok',
    ];

    /**
     * Origins this UMKM may choose, from its registration profile (owner decision 2026-12-09):
     * 'dibuat' if it processes materials, 'dibeli' if it keeps stock, 'layanan' if its business
     * type does not always keep stock (services). Goods that process may mix made and ready
     * goods. An incomplete profile (no type or an empty flag) hides nothing (BR-14).
     *
     * @return list<string> keys of self::ASAL, in display order
     */
    public static function asalBoleh(?Umkm $umkm): array
    {
        $semua = array_keys(self::ASAL);

        if (!$umkm?->rumpun || $umkm->memiliki_persediaan === null || $umkm->melakukan_produksi === null) {
            return $semua;
        }

        $selaluStok = RumpunUsaha::where('kode', $umkm->rumpun)->value('persediaan') === 'selalu';
        $boleh = array_values(array_filter([
            (bool) $umkm->melakukan_produksi ? 'dibuat' : null,
            (bool) $umkm->memiliki_persediaan ? 'dibeli' : null,
            !$selaluStok ? 'layanan' : null,
        ]));

        return $boleh ?: $semua;
    }

    /**
     * Does a sale of this product take finished goods from stock? Bought-ready goods always
     * do; made goods do when the UMKM uses production. Otherwise the recipe is used at sale.
     */
    public function pakaiStokProduk(?Umkm $umkm = null): bool
    {
        $umkm ??= $this->umkm;

        if ($this->asal === 'dibeli') {
            return true;
        }

        return $this->asal === 'dibuat' && (bool) $umkm?->pakaiProduksi()
            && ($this->relationLoaded('komposisi') ? $this->komposisi->isNotEmpty() : $this->komposisi()->exists());
    }

    /**
     * Biaya tiap bahan per 1 unit produk: qty resep (dalam satuan dasar bahan) x harga beli
     * terakhir. Dipakai tombol estimasi dan Daftar Produk agar angkanya sama.
     */
    public function rincianBiayaBahan(): array
    {
        $rincian = [];

        foreach ($this->komposisi()->with('bahan')->get() as $baris) {
            $bahan = $baris->bahan;
            // Baris resep lama yang menunjuk bahan UMKM lain diabaikan.
            if (!$bahan || (int) $bahan->umkm_id !== (int) $this->umkm_id) {
                continue;
            }

            $satuanResep = $baris->satuan ?? $bahan->satuan;
            $qtyResep    = (float) $baris->qty;
            $qtyDasar    = \App\Helpers\UnitConverter::isCompatible($satuanResep, $bahan->satuan)
                ? \App\Helpers\UnitConverter::convert($qtyResep, $satuanResep, $bahan->satuan)
                : $qtyResep;
            $harga = (float) $bahan->hargaBeliTerakhir();

            $rincian[] = [
                'nama_bahan'   => $bahan->nama_bahan,
                'qty_resep'    => $qtyResep,
                'satuan_resep' => $satuanResep,
                'qty_base'     => round($qtyDasar, 3),
                'satuan_dasar' => $bahan->satuan,
                'harga_unit'   => $harga,
                'biaya'        => $qtyDasar * $harga,
            ];
        }

        return $rincian;
    }

    /** Estimasi HPP per unit; null bila belum ada resep atau ada bahan yang belum pernah dibeli. */
    public function estimasiHpp(): ?float
    {
        $rincian = $this->rincianBiayaBahan();

        if ($rincian === [] || collect($rincian)->contains(fn ($r) => $r['harga_unit'] <= 0)) {
            return null;
        }

        return round(array_sum(array_column($rincian, 'biaya')), 2);
    }

    /**
     * Cost per unit of a ready-made product, for display (2026-12-09): average value of the
     * stock on hand, or the last stock-in price when none is left; null before any stock-in.
     */
    public function hargaPokokStok(?Umkm $umkm = null): ?float
    {
        $umkm ??= $this->umkm;
        $ledger = app(\App\Services\InventoryService::class)->buildLedger($umkm, 'produk', $this->id);

        if ($ledger['totalSaldoQty'] > 0) {
            return round($ledger['totalSaldoNilai'] / $ledger['totalSaldoQty'], 2);
        }

        $terakhir = StokMutasi::where('umkm_id', $umkm->id)->where('produk_id', $this->id)->where('jenis', 'MASUK')
            ->orderByDesc('tanggal')->orderByDesc('id')->value('harga_unit');

        return $terakhir === null ? null : (float) $terakhir;
    }

    /** Does this product have a cost to show? Services without a recipe have none. */
    public function punyaHpp(): bool
    {
        if ($this->asal !== 'layanan') {
            return true;
        }

        return $this->relationLoaded('komposisi') ? $this->komposisi->isNotEmpty() : $this->komposisi()->exists();
    }

    public function recalculateHpp(): float
    {
        $totalHpp = 0;

        // loop semua bahan di komposisi
        foreach ($this->komposisi()->with('bahan')->get() as $row) {
            $bahan = $row->bahan;
            if (!$bahan) {
                continue;
            }

            // harga rata-rata per 1 satuan bahan (misal per 1 gram / 1 ml / 1 pcs)
            $avgCost = $bahan->getAverageCost(); 

            // qty per 1 unit produk (sudah dalam satuan dasar bahan, karena tadi kita konversi)
            $qtyPerUnit = (float) $row->qty;

            // biaya bahan ini per 1 unit produk
            $biayaBahan = $qtyPerUnit * $avgCost;

            $totalHpp += $biayaBahan;
        }

        // TODO: nanti bisa ditambah overhead tenaga kerja, listrik, gas, dll di sini

        // simpan ke database
        $this->harga_pokok = $totalHpp;
        $this->save();

        return $totalHpp;
    }

}
