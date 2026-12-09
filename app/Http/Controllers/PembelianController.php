<?php

namespace App\Http\Controllers;

use App\Models\Pembelian;
use App\Models\PembelianDetail;
use App\Models\BahanBaku;
use App\Models\StokMutasi;
use App\Models\Produk;
use Illuminate\Http\Request;

class PembelianController extends Controller
{
    public function index(Request $request)
    {
        $umkm = auth()->user()->umkm;

        $query = Pembelian::where('umkm_id', $umkm->id)->with('details.bahan', 'details.produk');

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nomor_nota', 'like', "%{$search}%")
                  ->orWhere('supplier', 'like', "%{$search}%")
                  ->orWhereHas('details.produk', fn ($p) => $p->where('nama_produk', 'like', "%{$search}%"))
                  ->orWhereHas('details.bahan', fn ($b) => $b->where('nama_bahan', 'like', "%{$search}%"));
            });
        }

        $data = $query->orderByDesc('tanggal')->paginate(15)->withQueryString();

        // Ready-made products bought through Produk > Stok (owner 2026-12-09): listed here too,
        // from the same rows as the purchase report. Display only; each row links to its stock page.
        $produkBeli = StokMutasi::where('umkm_id', $umkm->id)
            ->where('ref_tipe', 'pembelian_produk')
            ->with('produk:id,nama_produk,satuan')
            ->when($request->filled('search'), fn ($q) => $q->whereHas('produk',
                fn ($p) => $p->where('nama_produk', 'like', '%' . $request->search . '%')))
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate(15, ['*'], 'hal_produk')->withQueryString();

        $bolehBahan = \App\Helpers\ModulAccess::boleh('bahan_baku', $umkm);

        return view('umkm.pembelian.index', compact('data', 'produkBeli', 'bolehBahan'));
    }

    public function create()
    {
        $umkm = auth()->user()->umkm;

        $bahan = BahanBaku::where('umkm_id', $umkm->id)->get();
        $kode = Pembelian::generateKode();
        $adaBahan = $bahan->where('is_archived', false)->isNotEmpty();

        // Ready-made products are bought on this same form (owner decision 2026-12-09).
        $produkDibeli = $this->produkDibeli($umkm)
            ->map(fn ($p) => ['id' => $p->id, 'nama' => $p->nama_produk, 'satuan' => $p->satuan])
            ->values();

        // Material lines only where the business has the material module.
        $bolehBahan = \App\Helpers\ModulAccess::boleh('bahan_baku', $umkm);

        return view('umkm.pembelian.create', compact('bahan', 'kode', 'adaBahan', 'produkDibeli', 'bolehBahan'));
    }

    public function store(Request $request)
    {
        $umkm = auth()->user()->umkm;

        // VALiDASI
        $request->validate([
            'tanggal'   => 'required|date',
            'nomor_nota'=> 'nullable|string|max:100',
            'supplier'  => 'nullable|string|max:100',
            'catatan'   => 'nullable|string',
            'bukti_pembelian' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',

            'bahan_id.*'    => ['nullable', \Illuminate\Validation\Rule::exists('bahan_baku', 'id')->where('umkm_id', $umkm->id)],
            'produk_id.*'   => ['nullable', \Illuminate\Validation\Rule::exists('produk', 'id')->where('umkm_id', $umkm->id)->where('asal', 'dibeli')],
            'qty.*'         => 'nullable|numeric|min:0.001',
            'harga_beli.*'  => 'nullable|numeric|min:0',
        ], [
            'produk_id.*.exists' => 'Produk yang dibeli harus produk dengan asal "dibeli jadi".',
        ]);

        // A purchase needs at least one item picked from master data with a
        // quantity and a price above zero; otherwise nothing is saved or journaled.
        $salahBaris = $this->periksaBaris($request, \App\Helpers\ModulAccess::boleh('bahan_baku', $umkm));
        if ($salahBaris) {
            return back()->withInput()->withErrors($salahBaris);
        }

        $buktiPath = null;
        if ($request->hasFile('bukti_pembelian')) {
            $buktiPath = $request->file('bukti_pembelian')->store('bukti_pembelian', 'public');
        }

        $pembelian = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $umkm, $buktiPath) {
            // SIMPAN HEADER
            $pembelian = Pembelian::create([
                'umkm_id'        => $umkm->id,
                'kode_pembelian' => Pembelian::generateKode(),
                'nomor_nota'     => $request->nomor_nota,
                'tanggal'        => $request->tanggal,
                'supplier'       => $request->supplier,
                'catatan'        => $request->catatan,
                'bukti_pembelian'=> $buktiPath,
                'total'          => 0,
            ]);

            $total = 0;
            $totalProduk = 0;

            // SIMPAN DETAIL: each line is a material (bahan_id) or a bought-ready product (produk_id).
            foreach ($this->barisTerisi($request) as [$bahanId, $produkId, $qty, $harga]) {
                $subtotal = $qty * $harga;
                $total += $subtotal;
                if ($produkId) {
                    $totalProduk += $subtotal;
                }

                PembelianDetail::create([
                    'pembelian_id' => $pembelian->id,
                    'bahan_id'     => $bahanId,
                    'produk_id'    => $produkId,
                    'qty'          => $qty,
                    'harga_beli'   => $harga,
                    'subtotal'     => $subtotal,
                ]);

                // Stock movement for the material or product (one ledger per item).
                \App\Models\StokMutasi::create([
                    'umkm_id'      => $umkm->id,
                    'bahan_id'     => $bahanId,
                    'produk_id'    => $produkId,
                    'tanggal'      => $pembelian->tanggal,
                    'jenis'        => 'MASUK',
                    'qty'          => $qty,
                    'harga_unit'   => $harga,
                    'ref_tipe'     => 'pembelian',
                    'ref_id'       => $pembelian->id,
                    'ref_detail_id'=> $pembelian->id // Sementara pakai ID header, kalau butuh detail ID nanti disesuaikan
                ]);

                // Cached stock figures shown in the master data lists.
                if ($produkId) {
                    $produk = Produk::find($produkId);
                    $produk->update(['stok' => (float) $produk->stok + $qty]);
                } else {
                    $bahan = BahanBaku::find($bahanId);
                    $bahan->update(['stok_awal' => ($bahan->stok_awal ?? 0) + $qty]);
                }
            }

            $pembelian->update(['total' => $total]);

            // Journal: materials Dr 114/510, products Dr 115, Cr Kas.
            (new \App\Services\AccountingService())->jurnalPembelian($umkm, $pembelian, $total, $totalProduk);

            return $pembelian;
        });

        return redirect()
            ->route('umkm.pembelian.index')
            ->with('success', 'Pembelian berhasil disimpan, mutasi stok tercatat, dan jurnal otomatis terbentuk.');
    }

    public function edit($id)
    {
        $umkm = auth()->user()->umkm;
        $pembelian = Pembelian::where('umkm_id', $umkm->id)->findOrFail($id);

        return view('umkm.pembelian.edit', compact('pembelian'));
    }

    public function destroy($id)
    {
        $umkm = auth()->user()->umkm;
        $pembelian = Pembelian::where('umkm_id', $umkm->id)->findOrFail($id);

        if ($pembelian->isUsed()) {
            return redirect()
                ->route('umkm.pembelian.index')
                ->with('error', 'Pembelian gagal dihapus. Barang dari transaksi ini sudah terpakai atau terjual.');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($pembelian) {
            // Revert the cached stock figures of materials and products
            foreach ($pembelian->details as $detail) {
                if ($detail->produk_id) {
                    $produk = Produk::find($detail->produk_id);
                    $produk?->update(['stok' => max(0, (float) $produk->stok - (float) $detail->qty)]);
                    continue;
                }
                $bahan = \App\Models\BahanBaku::find($detail->bahan_id);
                if ($bahan) {
                    $bahan->update([
                        'stok_awal' => max(0, ($bahan->stok_awal ?? 0) - $detail->qty)
                    ]);
                }
            }

            // Hapus Stok Mutasi (MASUK)
            \App\Models\StokMutasi::where('ref_tipe', 'pembelian')
                ->where('ref_id', $pembelian->id)
                ->delete();

            // Hapus Jurnal Umum otomatis ter-create by system
            \App\Models\JurnalUmum::where('umkm_id', $pembelian->umkm_id)
                ->where('ref_tipe', 'pembelian')
                ->where('ref_id', $pembelian->id)
                ->delete();

            // Hapus Detail (Jika tidak cascade)
            $pembelian->details()->delete();

            // Hapus file bukti
            if ($pembelian->bukti_pembelian) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($pembelian->bukti_pembelian);
            }

            // Hapus Pembelian Utama
            $pembelian->delete();
        });

        return redirect()
            ->route('umkm.pembelian.index')
            ->with('success', 'Riwayat Pembelian berhasil dihapus, mutasi stok ditarik kembali.');
    }

    public function update(Request $request, $id)
    {
        $umkm = auth()->user()->umkm;
        $pembelian = Pembelian::where('umkm_id', $umkm->id)->findOrFail($id);

        if ($pembelian->isUsed()) {
            return redirect()
                ->route('umkm.pembelian.index')
                ->with('error', 'Pembelian gagal diedit. Barang dari transaksi ini sudah terpakai atau terjual.');
        }

        $request->validate([
            'nomor_nota'=> 'nullable|string|max:100',
            'supplier'  => 'nullable|string|max:100',
            'catatan'   => 'nullable|string',
            'bukti_pembelian' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        if ($request->hasFile('bukti_pembelian')) {
            $buktiPath = $request->file('bukti_pembelian')->store('bukti_pembelian', 'public');
            $pembelian->bukti_pembelian = $buktiPath;
        }

        $pembelian->nomor_nota = $request->nomor_nota;
        $pembelian->supplier = $request->supplier;
        $pembelian->catatan = $request->catatan;
        $pembelian->save();

        return redirect()
            ->route('umkm.pembelian.index')
            ->with('success', 'Informasi Pembelian dan Bukti berhasil diperbarui (Isi barang tidak diubah demi menjaga integritas Kartu Stok).');
    }

    /**
     * Row checks for a new purchase. Returns error messages keyed by field, or an
     * empty array when at least one row is complete and no row is half filled.
     */
    private function periksaBaris(Request $request, bool $bolehBahan): array
    {
        $salah = [];
        $adaItem = false;

        foreach ($this->indeksBaris($request) as $i) {
            $bahanId  = $request->input("bahan_id.$i");
            $produkId = $request->input("produk_id.$i");
            $qty   = (float) ($request->input("qty.$i") ?? 0);
            $harga = (float) ($request->input("harga_beli.$i") ?? 0);
            $no    = $i + 1;

            if (!$bahanId && !$produkId) {
                if ($qty > 0 || $harga > 0) {
                    $salah["bahan_id.$i"] = "Baris {$no}: pilih barang dari daftar master data.";
                }
                continue;
            }
            if ($bahanId && !$bolehBahan) {
                $salah["bahan_id.$i"] = "Baris {$no}: usaha Anda tidak memakai bahan baku.";
                continue;
            }
            if ($qty <= 0) {
                $salah["qty.$i"] = "Baris {$no}: jumlah harus lebih dari 0.";
                continue;
            }
            if ($harga <= 0) {
                $salah["harga_beli.$i"] = "Baris {$no}: harga beli harus lebih dari 0.";
                continue;
            }
            $adaItem = true;
        }

        if (!$salah && !$adaItem) {
            $salah['detail'] = 'Isi minimal satu barang dari master data, lengkap dengan jumlah dan harga beli.';
        }

        return $salah;
    }

    /** Row indexes sent by the form (material or product picker, quantity, price). */
    private function indeksBaris(Request $request): array
    {
        $kunci = array_merge(
            array_keys($request->input('bahan_id', [])),
            array_keys($request->input('produk_id', [])),
            array_keys($request->input('qty', []))
        );

        return array_values(array_unique($kunci));
    }

    /** Complete rows as [bahanId|null, produkId|null, qty, harga]; a product wins if both are set. */
    private function barisTerisi(Request $request): array
    {
        $baris = [];
        foreach ($this->indeksBaris($request) as $i) {
            $produkId = $request->input("produk_id.$i") ?: null;
            $bahanId  = $produkId ? null : ($request->input("bahan_id.$i") ?: null);
            $qty   = (float) ($request->input("qty.$i") ?? 0);
            $harga = (float) ($request->input("harga_beli.$i") ?? 0);
            if (($bahanId || $produkId) && $qty > 0) {
                $baris[] = [$bahanId ? (int) $bahanId : null, $produkId ? (int) $produkId : null, $qty, $harga];
            }
        }

        return $baris;
    }

    /** Active bought-ready products of this business, the items this form can buy besides materials. */
    private function produkDibeli($umkm)
    {
        return Produk::where('umkm_id', $umkm->id)->where('asal', 'dibeli')
            ->where(fn ($q) => $q->where('aktif', true)->orWhereNull('aktif'))
            ->orderBy('nama_produk')->get(['id', 'nama_produk', 'satuan']);
    }
}
