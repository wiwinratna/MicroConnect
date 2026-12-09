<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Models\StokMutasi;
use App\Services\InventoryService;
use App\Services\ProdukStokService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Stock page of one product: history of stock movements and the "add stock" form
 * (cash purchase of finished goods, or opening stock). Owner decision 2026-11-29.
 */
class ProdukStokController extends Controller
{
    public function __construct(private ProdukStokService $layanan, private InventoryService $persediaan) {}

    public function index(Produk $produk)
    {
        $umkm = auth()->user()->umkm;
        abort_unless($produk->umkm_id === $umkm->id, 404);

        if (!$produk->pakaiStokProduk($umkm)) {
            return redirect()->route('umkm.produk.index')->with('error', "Produk '{$produk->nama_produk}' tidak memakai stok produk.");
        }

        return view('umkm.produk.stok', [
            'produk'  => $produk,
            'stok'    => $this->persediaan->getStok($umkm->id, 'produk', $produk->id),
            'riwayat' => StokMutasi::where('umkm_id', $umkm->id)->where('produk_id', $produk->id)
                ->orderByDesc('tanggal')->orderByDesc('id')->paginate(15),
            // Purchases go through Transaksi > Pembelian (owner decision 2026-12-09); only opening stock here.
            'boleh'   => ['stok_awal'],
        ]);
    }

    public function store(Request $request, Produk $produk)
    {
        $umkm = auth()->user()->umkm;
        abort_unless($produk->umkm_id === $umkm->id, 404);

        $data = $request->validate([
            'jenis'      => ['required', Rule::in(['stok_awal'])],
            'tanggal'    => ['required', 'date', 'before_or_equal:today'],
            'qty'        => ['required', 'numeric', 'min:0.001'],
            'harga_unit' => ['required', 'numeric', 'min:0'],
            'catatan'    => ['nullable', 'string', 'max:255'],
        ], [
            'qty.required'            => 'Jumlah wajib diisi.',
            'qty.min'                 => 'Jumlah harus lebih dari 0.',
            'harga_unit.required'     => 'Harga per unit wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
        ]);

        try {
            $this->layanan->tambah($umkm, $produk, $data['jenis'], $data['tanggal'], (float) $data['qty'], (float) $data['harga_unit'], $data['catatan'] ?? null);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('umkm.produk.stok', $produk->id)
            ->with('success', 'Stok ' . $produk->nama_produk . ' bertambah ' . format_angka($data['qty']) . '.');
    }

    public function destroy(Produk $produk, StokMutasi $mutasi)
    {
        $umkm = auth()->user()->umkm;
        abort_unless($produk->umkm_id === $umkm->id, 404);

        try {
            $this->layanan->batal($umkm, $produk, $mutasi);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Penambahan stok dibatalkan.');
    }
}
