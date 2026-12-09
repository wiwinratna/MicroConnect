<?php

namespace App\Http\Controllers\Umkm;

use App\Http\Controllers\Controller;
use App\Services\KartuStokService;
use Illuminate\Http\Request;

/**
 * Stock card page: one card per material or per product that uses product stock
 * (2026-12-09). A business without materials opens on its products.
 */
class KartuStokController extends Controller
{
    public function __construct(private KartuStokService $kartu) {}

    public function index(Request $request)
    {
        $umkm  = auth()->user()->umkm;
        $bulan = $request->get('bulan', now()->format('Y-m'));
        $daftar = $this->kartu->daftar($umkm);

        $jenis = $request->filled('produk_id') ? 'produk' : ($request->filled('bahan_id') ? 'bahan' : $request->get('jenis'));
        if (!isset(KartuStokService::JENIS[$jenis])) {
            $jenis = $daftar['bahan']->isEmpty() && $daftar['produk']->isNotEmpty() ? 'produk' : 'bahan';
        }

        $item = $this->kartu->item($umkm, $jenis, $request->get($jenis . '_id'));
        $kartu = $item
            ? $this->kartu->bulan($umkm, $item, $bulan)
            : ['saldoAwalQty' => 0, 'saldoAwalNilai' => 0, 'saldoAwalBatches' => [], 'ledger' => [], 'activeBatches' => []];

        return view('umkm.laporan.kartu_stok', array_merge($kartu, [
            'umkm'       => $umkm,
            'bulan'      => $bulan,
            'jenis'      => $jenis,
            'item'       => $item,
            'produkList' => $daftar['produk'],
            'adaBahan'   => $daftar['bahan']->isNotEmpty(),
        ]));
    }
}
