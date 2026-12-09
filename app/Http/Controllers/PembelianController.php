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

        $query = Pembelian::where('umkm_id', $umkm->id)->with('details.bahan');

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nomor_nota', 'like', "%{$search}%")
                  ->orWhere('supplier', 'like', "%{$search}%");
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

        // Ready-made products are bought through Produk > Stok, not this form; the
        // form uses this list to point the user there when they type such a name.
        $produkDibeli = Produk::where('umkm_id', $umkm->id)->where('asal', 'dibeli')
            ->orderBy('nama_produk')->get(['id', 'nama_produk'])
            ->map(fn ($p) => ['nama' => $p->nama_produk, 'url' => route('umkm.produk.stok', $p->id)])
            ->values();

        // Trading businesses that do not process materials have no material module;
        // the page then guides them to Produk > Stok instead of a form they cannot use.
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
            'qty.*'         => 'nullable|numeric|min:0.001',
            'harga_beli.*'  => 'nullable|numeric|min:0',
        ]);

        // A purchase needs at least one material picked from master data with a
        // quantity and a price above zero; otherwise nothing is saved or journaled.
        $salahBaris = $this->periksaBaris($request);
        if ($salahBaris) {
            return back()->withInput()->withErrors($salahBaris);
        }

        $buktiPath = null;
        if ($request->hasFile('bukti_pembelian')) {
            $buktiPath = $request->file('bukti_pembelian')->store('bukti_pembelian', 'public');
        }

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

        // SIMPAN DETAIL
        foreach ($request->bahan_id ?? [] as $i => $bahanId) {

            if (!$bahanId) continue;

            $qty = $request->qty[$i] ?? 0;
            $harga = $request->harga_beli[$i] ?? 0;

            if ($qty <= 0) continue;

            $subtotal = $qty * $harga;
            $total += $subtotal;

            PembelianDetail::create([
                'pembelian_id' => $pembelian->id,
                'bahan_id'     => $bahanId,
                'qty'          => $qty,
                'harga_beli'   => $harga,
                'subtotal'     => $subtotal,
            ]);

            // MENCATAT MUTASI STOK BAHAN BAKU 
            \App\Models\StokMutasi::create([
                'umkm_id'      => $umkm->id,
                'bahan_id'     => $bahanId,
                'tanggal'      => $pembelian->tanggal,
                'jenis'        => 'MASUK',
                'qty'          => $qty,
                'harga_unit'   => $harga,
                'ref_tipe'     => 'pembelian',
                'ref_id'       => $pembelian->id,
                'ref_detail_id'=> $pembelian->id // Sementara pakai ID header, kalau butuh detail ID nanti disesuaikan
            ]);

            // STOK AWAL BahanBaku BISA DIKOSONGKAN atau DIUPDATE untuk caching.
            // Sesuai sistem, kita akan gunakan $bahan->stok_awal sebagai cache visual saja.
            $bahan = BahanBaku::find($bahanId);
            $stokBaru = ($bahan->stok_awal ?? 0) + $qty;
            
            $bahan->update([
                'stok_awal' => $stokBaru,
            ]);
        }

        $pembelian->update(['total' => $total]);

        // ======================
        // (E) DELEGATE POSTING JURNAL KE ACCOUNTING SERVICE
        // ======================
        $accService = new \App\Services\AccountingService();
        $accService->jurnalPembelian($umkm, $pembelian, $total);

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
                ->with('error', 'Pembelian gagal dihapus. Stok bahan dari transaksi ini sudah dicatat penggunaannya (telah direstock keluar).');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($pembelian) {
            // Revert stok awal visual cache
            foreach ($pembelian->details as $detail) {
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
                ->with('error', 'Pembelian gagal diedit. Stok bahan dari transaksi ini sudah dicatat penggunaannya (telah direstock keluar).');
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
    private function periksaBaris(Request $request): array
    {
        $salah = [];
        $adaItem = false;

        foreach ($request->input('bahan_id', []) as $i => $bahanId) {
            $qty   = (float) ($request->input("qty.$i") ?? 0);
            $harga = (float) ($request->input("harga_beli.$i") ?? 0);
            $no    = $i + 1;

            if (!$bahanId) {
                if ($qty > 0 || $harga > 0) {
                    $salah["bahan_id.$i"] = "Baris {$no}: pilih bahan dari daftar Master Data Bahan.";
                }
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
            $salah['detail'] = 'Isi minimal satu bahan dari Master Data Bahan, lengkap dengan jumlah dan harga beli.';
        }

        return $salah;
    }
}
