<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Models\Produksi;
use App\Services\ProduksiService;
use DomainException;
use Illuminate\Http\Request;

/**
 * Production (switched on 2026-11-29 for every UMKM that processes materials).
 * Materials leave stock by recipe; finished goods enter stock; see ProduksiService.
 */
class ProduksiController extends Controller
{
    public function __construct(private ProduksiService $layanan) {}

    public function index()
    {
        $umkm = auth()->user()->umkm;
        if ($tolak = $this->tolakBilaTidakProduksi()) {
            return $tolak;
        }

        return view('umkm.produksi.index', [
            'daftar' => Produksi::where('umkm_id', $umkm->id)->with('details')
                ->orderByDesc('tanggal')->orderByDesc('id')->paginate(15),
            'produk' => Produk::where('umkm_id', $umkm->id)->pluck('nama_produk', 'id'),
        ]);
    }

    public function create()
    {
        $umkm = auth()->user()->umkm;
        if ($tolak = $this->tolakBilaTidakProduksi()) {
            return $tolak;
        }

        $produk = Produk::where('umkm_id', $umkm->id)->with('komposisi.bahan')
            ->where('asal', 'dibuat')->orderBy('nama_produk')->get()->filter(fn ($p) => $p->komposisi->isNotEmpty())->values();

        // Recipe per product for the live "materials used" estimate on the form.
        $resep = $produk->mapWithKeys(fn ($p) => [$p->id => $p->komposisi->filter(fn ($k) => $k->bahan)->map(fn ($k) => [
            'nama' => $k->bahan->nama_bahan, 'qty' => (float) $k->qty, 'satuan' => $k->satuan ?? $k->bahan->satuan,
        ])->values()]);

        return view('umkm.produksi.create', compact('produk', 'resep'));
    }

    public function store(Request $request)
    {
        if ($tolak = $this->tolakBilaTidakProduksi()) {
            return $tolak;
        }

        $data = $request->validate([
            'tanggal'          => ['required', 'date', 'before_or_equal:today'],
            'catatan'          => ['nullable', 'string', 'max:500'],
            'biaya_lain'       => ['nullable', 'numeric', 'min:0'],
            'produk_id'        => ['required', 'array', 'min:1'],
            'produk_id.*'      => ['nullable', 'integer'],
            'qty_hasil'        => ['required', 'array'],
            'qty_hasil.*'      => ['nullable', 'numeric', 'min:0'],
        ], [
            'tanggal.required'        => 'Tanggal produksi wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal produksi tidak boleh di masa depan.',
            'biaya_lain.min'          => 'Biaya lain tidak boleh minus.',
            'produk_id.required'      => 'Pilih minimal satu produk.',
        ]);

        $baris = [];
        foreach ($data['produk_id'] as $i => $produkId) {
            $baris[] = ['produk_id' => $produkId, 'qty' => (float) ($data['qty_hasil'][$i] ?? 0)];
        }

        try {
            $produksi = $this->layanan->catat(
                auth()->user()->umkm, $data['tanggal'], $baris, (float) ($data['biaya_lain'] ?? 0), $data['catatan'] ?? null
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('umkm.produksi.index')
            ->with('success', "Produksi {$produksi->kode_produksi} disimpan. Stok bahan berkurang dan stok produk bertambah.");
    }

    public function destroy($id)
    {
        $umkm = auth()->user()->umkm;
        $produksi = Produksi::where('umkm_id', $umkm->id)->findOrFail($id);

        try {
            $this->layanan->batal($umkm, $produksi);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Produksi dibatalkan. Stok bahan dan produk dikembalikan.');
    }

    /** Production is only for UMKM whose profile says they process materials. */
    private function tolakBilaTidakProduksi()
    {
        if (auth()->user()->umkm?->pakaiProduksi()) {
            return null;
        }

        return redirect()->route('umkm.dashboard')
            ->with('error', 'Menu Produksi hanya untuk usaha yang mengolah bahan menjadi produk. Hubungi Admin bila data usaha Anda belum sesuai.');
    }
}
