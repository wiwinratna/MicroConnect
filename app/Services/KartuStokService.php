<?php

namespace App\Services;

use App\Models\BahanBaku;
use App\Models\Produk;
use App\Models\StokMutasi;
use App\Models\Umkm;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Stock cards for materials and for products (owner decision 2026-12-09): one card per
 * item, as PSAK 14 practice. Products have a card when their sales take finished goods
 * from stock (ready-made goods, or made goods with production). Display only.
 */
class KartuStokService
{
    public const JENIS = ['bahan' => 'Bahan baku', 'produk' => 'Produk'];

    public function __construct(private InventoryService $persediaan) {}

    /** @return array{bahan: Collection, produk: Collection} items that can have a stock card */
    public function daftar(Umkm $umkm): array
    {
        return [
            'bahan'  => BahanBaku::where('umkm_id', $umkm->id)->orderBy('nama_bahan')->get(),
            'produk' => Produk::where('umkm_id', $umkm->id)->with('komposisi')->orderBy('nama_produk')->get()
                ->filter(fn (Produk $p) => $p->pakaiStokProduk($umkm))->values(),
        ];
    }

    /** One item as {jenis, id, nama, satuan}, or null when it is not this UMKM's. */
    public function item(Umkm $umkm, string $jenis, mixed $id): ?object
    {
        if (!$id || !isset(self::JENIS[$jenis])) {
            return null;
        }

        $model = $jenis === 'produk'
            ? Produk::where('umkm_id', $umkm->id)->find($id)
            : BahanBaku::where('umkm_id', $umkm->id)->find($id);

        return $model ? (object) [
            'jenis'  => $jenis,
            'id'     => $model->id,
            'nama'   => $jenis === 'produk' ? $model->nama_produk : $model->nama_bahan,
            'satuan' => $model->satuan,
        ] : null;
    }

    /**
     * Card rows of one month: balance before the month, the month's rows, and the cost
     * layers at its end (or at the opening when nothing moved).
     */
    public function bulan(Umkm $umkm, object $item, string $bulan): array
    {
        $hasil = $this->persediaan->buildLedger($umkm, $item->jenis, $item->id);
        $awalBulan = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth()->toDateString();
        $akhirBulan = Carbon::parse($awalBulan)->endOfMonth()->toDateString();

        $data = ['saldoAwalQty' => 0, 'saldoAwalNilai' => 0, 'saldoAwalBatches' => [], 'ledger' => []];
        foreach ($hasil['ledger'] as $row) {
            $tanggal = Carbon::parse($row['tanggal'])->toDateString();
            if ($tanggal < $awalBulan) {
                $data['saldoAwalQty'] = $row['saldo_qty'];
                $data['saldoAwalNilai'] = $row['saldo_nilai'];
                $data['saldoAwalBatches'] = $row['active_batches_snapshot'] ?? [];
            } elseif ($tanggal <= $akhirBulan) {
                $data['ledger'][] = $row;
            }
        }

        $data['activeBatches'] = $data['ledger'] !== []
            ? (end($data['ledger'])['active_batches_snapshot'] ?? [])
            : $data['saldoAwalBatches'];

        return $data;
    }

    /**
     * Movements per item in a period, materials first, then products.
     *
     * @return Collection<int, array{jenis:string, nama:string, satuan:string, masuk:float, keluar:float, saldo:float, nilai_masuk:float}>
     */
    public function rekap(Umkm $umkm, string $awal, string $akhir): Collection
    {
        $mutasi = StokMutasi::where('umkm_id', $umkm->id)->whereBetween('tanggal', [$awal, $akhir])
            ->with(['bahan', 'produk'])->orderBy('tanggal')->get();

        $baris = fn (Collection $items, string $jenis, ?string $nama, ?string $satuan) => [
            'jenis'       => self::JENIS[$jenis],
            'nama'        => $nama ?? 'N/A',
            'satuan'      => $satuan ?? '',
            'masuk'       => $masuk = $items->where('jenis', 'MASUK')->sum('qty'),
            'keluar'      => $keluar = $items->where('jenis', 'KELUAR')->sum('qty'),
            'saldo'       => $masuk - $keluar,
            'nilai_masuk' => $items->where('jenis', 'MASUK')->sum(fn ($m) => $m->qty * (float) $m->harga_unit),
        ];

        $bahan = $mutasi->whereNotNull('bahan_id')->groupBy('bahan_id')
            ->map(fn ($items) => $baris($items, 'bahan', $items->first()->bahan?->nama_bahan, $items->first()->bahan?->satuan));
        $produk = $mutasi->whereNull('bahan_id')->whereNotNull('produk_id')->groupBy('produk_id')
            ->map(fn ($items) => $baris($items, 'produk', $items->first()->produk?->nama_produk, $items->first()->produk?->satuan));

        return $bahan->values()->concat($produk->values());
    }
}
