<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Models\BahanBaku;
use App\Models\ProdukBahan;
use Illuminate\Http\Request;
use App\Helpers\UnitConverter;
use Illuminate\Support\Facades\Storage;
use App\Models\AnggaranBulanan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ProdukController extends Controller
{
    public function index()
    {
        $umkm = auth()->user()->umkm;

        $data = Produk::where('umkm_id', $umkm->id)
                      ->with('komposisi.bahan') // optional, kalau mau tampil di tabel
                      ->orderBy('nama_produk')
                      ->get();

        return view('umkm.produk.index', compact('data'));
    }

public function create()
{
    $umkm = auth()->user()->umkm;
    $kode = Produk::generateKode();

    // [NONAKTIF SEMENTARA] Overhead dari AnggaranBulanan dinonaktifkan
    // $periode = now()->format('Y-m');
    // $anggaran = AnggaranBulanan::where('umkm_id', $umkm->id)
    //     ->where('periode', $periode)
    //     ->first();
    // $overheadPerUnit = 0;
    // if ($anggaran && (float)$anggaran->target_unit > 0) {
    //     $overheadPerUnit = (float)$anggaran->total / (float)$anggaran->target_unit;
    // }
    $overheadPerUnit = 0; // sementara 0 selama fitur Anggaran dinonaktifkan

    // === bahan baku + harga beli terakhir (dari pembelian_detail) ===
    $bahanBaku = BahanBaku::query()
        ->where('umkm_id', $umkm->id)
        ->select('bahan_baku.*')
        ->selectSub(function ($q) use ($umkm) {
            $q->from('pembelian_detail')
              ->join('pembelian', 'pembelian.id', '=', 'pembelian_detail.pembelian_id')
              ->whereColumn('pembelian_detail.bahan_id', 'bahan_baku.id')
              ->where('pembelian.umkm_id', $umkm->id)
              ->orderByDesc('pembelian.tanggal')
              ->orderByDesc('pembelian_detail.id')
              ->limit(1)
              ->select('pembelian_detail.harga_beli');
        }, 'harga_last')
        ->orderBy('nama_bahan')
        ->get();

    $satuanOptions = \App\Helpers\UnitConverter::getUiOptions();

    $asalBoleh = $this->asalBoleh();

    return view('umkm.produk.create', compact('kode', 'bahanBaku', 'overheadPerUnit', 'satuanOptions', 'asalBoleh'));
}

    public function store(Request $request)
    {
        $umkm = auth()->user()->umkm;

        $request->validate([
            'nama_produk'  => 'required|string|max:255',
            'kategori'     => 'nullable|string|max:100',
            'satuan_produk' => 'nullable|string|max:50',
            'harga_jual'   => 'nullable|numeric|min:0',
            'keterangan'   => 'nullable|string',
            'foto'         => 'nullable|image|max:2048',
            'asal'         => ['nullable', \Illuminate\Validation\Rule::in(array_keys(Produk::ASAL))],

            // komposisi
            'bahan_id.*'   => ['nullable', \Illuminate\Validation\Rule::exists('bahan_baku', 'id')->where('umkm_id', $umkm->id)],
            'qty.*'        => 'nullable|numeric|min:0',
            'satuan.*'     => 'nullable|string|max:50',
        ]);

        $asal = $this->asalDari($request);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('produk', 'public');
        }

        $produk = Produk::create([
        'umkm_id'     => $umkm->id,
        'kode_produk' => Produk::generateKode(),
        'nama_produk' => $request->nama_produk,
        'kategori'    => $request->kategori,
        'satuan'      => $request->satuan_produk,
        'asal'        => $asal,
        'harga_pokok' => $request->harga_pokok ?? 0, // <-- patokan HPP tersimpan
        'harga_jual'  => $request->harga_jual ?? 0,
        'aktif'       => true,
        'keterangan'  => $request->keterangan,
        'stok'        => 0,
        'foto_path'   => $fotoPath,
    ]);

        // 2) simpan komposisi (jika ada); bought-ready goods have no recipe
        if ($request->bahan_id && $asal !== 'dibeli') {
            foreach ($request->bahan_id as $i => $bahanId) {
                $qtyInput   = $request->qty[$i]    ?? null;
                $unitInput  = $request->satuan[$i] ?? null; // satuan yang dipilih user di form

                if (!$bahanId || !$qtyInput) {
                    continue; // skip baris kosong
                }

                // ambil data bahan, termasuk satuan dasarnya (misal: 'ml', 'gram', 'pcs')
                $bahan = BahanBaku::find($bahanId);
                if (!$bahan) {
                    continue;
                }

                // kalau user gak pilih satuan → anggap satuannya sama dengan satuan bahan
                if (!$unitInput) {
                    $qtyFinal   = (float) $qtyInput;
                    $satuanFinal = $bahan->satuan;   // misal 'ml'
                } else {
                    // convert dari satuan input → satuan dasar bahan
                    $qtyFinal = UnitConverter::convert(
                        (float) $qtyInput,
                        $unitInput,      // dari form
                        $bahan->satuan   // satuan bahan di tabel bahan_baku
                    );
                    $satuanFinal = $bahan->satuan;
                }

                ProdukBahan::create([
                    'produk_id' => $produk->id,
                    'bahan_id'  => $bahan->id,
                    'qty'       => $qtyFinal,    // SUDAH dalam satuan bahan
                    'satuan'    => $satuanFinal, // simpan satuan bahan, biar konsisten
                ]);
            }
        }


        return redirect()
            ->route('umkm.produk.index')
            ->with('success', 'Produk & komposisinya berhasil ditambahkan.');
    }

    public function edit(Produk $produk)
    {
        $umkm = auth()->user()->umkm;
        if ($produk->umkm_id !== $umkm->id) {
            abort(403);
        }

        // bahan baku untuk dropdown
        $bahanBaku = BahanBaku::where('umkm_id', $umkm->id)
                        ->orderBy('nama_bahan')
                        ->get();

        // komposisi yang sudah ada
        $komposisi = $produk->komposisi()->with('bahan')->get();
        $satuanOptions = \App\Helpers\UnitConverter::getUiOptions();

        $asalBoleh = $this->asalBoleh($produk);

        return view('umkm.produk.edit', compact('produk', 'bahanBaku', 'komposisi', 'satuanOptions', 'asalBoleh'));
    }

    public function update(Request $request, Produk $produk)
    {
        $umkm = auth()->user()->umkm;
        if ($produk->umkm_id !== $umkm->id) {
            abort(403);
        }

        $request->validate([
            'nama_produk'  => 'required|string|max:255',
            'kategori'     => 'nullable|string|max:100',
            'satuan_produk' => 'nullable|string|max:50',
            'harga_jual'   => 'nullable|numeric|min:0',
            'keterangan'   => 'nullable|string',
            'foto'         => 'nullable|image|max:2048',
            'asal'         => ['nullable', \Illuminate\Validation\Rule::in(array_keys(Produk::ASAL))],

            'bahan_id.*'   => ['nullable', \Illuminate\Validation\Rule::exists('bahan_baku', 'id')->where('umkm_id', $umkm->id)],
            'qty.*'        => 'nullable|numeric|min:0',
            'satuan.*'     => 'nullable|string|max:50',
        ]);

        $asal = $this->asalDari($request, $produk);
        if ($asal !== $produk->asal && app(\App\Services\InventoryService::class)->getStok($umkm->id, 'produk', $produk->id) > 0) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'asal' => 'Asal produk tidak bisa diganti selama masih ada stok produk ini.',
            ]);
        }

        $dataUpdate = [
            'asal'        => $asal,
            'nama_produk' => $request->nama_produk,
            'kategori'    => $request->kategori,
            'harga_jual'  => $request->harga_jual ?? 0,
            'keterangan'  => $request->keterangan,
        ];

        if ($request->has('satuan_produk')) {
            $dataUpdate['satuan'] = $request->satuan_produk;
        }

        if ($request->hasFile('foto')) {
            if ($produk->foto_path && Storage::disk('public')->exists($produk->foto_path)) {
                Storage::disk('public')->delete($produk->foto_path);
            }

            $dataUpdate['foto_path'] = $request->file('foto')->store('produk', 'public');
        }

        // 1) update data produk
        $produk->update($dataUpdate);

        // 2) hapus komposisi lama
        $produk->komposisi()->delete();

        // 3) simpan komposisi baru; bought-ready goods have no recipe
        if ($request->bahan_id && $asal !== 'dibeli') {
            foreach ($request->bahan_id as $i => $bahanId) {
                $qtyInput   = $request->qty[$i]    ?? null;
                $unitInput  = $request->satuan[$i] ?? null;

                if (!$bahanId || !$qtyInput) {
                    continue;
                }

                $bahan = BahanBaku::find($bahanId);
                if (!$bahan) {
                    continue;
                }

                if (!$unitInput) {
                    $qtyFinal    = (float) $qtyInput;
                    $satuanFinal = $bahan->satuan;
                } else {
                    $qtyFinal = UnitConverter::convert(
                        (float) $qtyInput,
                        $unitInput,
                        $bahan->satuan
                    );
                    $satuanFinal = $bahan->satuan;
                }

                ProdukBahan::create([
                    'produk_id' => $produk->id,
                    'bahan_id'  => $bahan->id,
                    'qty'       => $qtyFinal,
                    'satuan'    => $satuanFinal,
                ]);
            }
        }

        return redirect()
            ->route('umkm.produk.index')
            ->with('success', 'Produk & komposisinya berhasil diperbarui.');
    }

    public function destroy(Produk $produk)
    {
        $umkm = auth()->user()->umkm;
        if ($produk->umkm_id !== $umkm->id) {
            abort(403);
        }

        if ($produk->foto_path && Storage::disk('public')->exists($produk->foto_path)) {
            Storage::disk('public')->delete($produk->foto_path);
        }

        // komposisi akan ikut terhapus kalau foreign key onDelete('cascade')
        $produk->delete();

        return redirect()
            ->route('umkm.produk.index')
            ->with('success', 'Produk berhasil dihapus.');
    }

public function hitungHpp(Produk $produk, Request $request)
{
    $umkm = auth()->user()->umkm;
    if ($produk->umkm_id !== $umkm->id) abort(403);

    // === 1. Detail biaya bahan dari resep ===
    $rincian     = $produk->rincianBiayaBahan();
    $biayaBahan  = (float) array_sum(array_column($rincian, 'biaya'));
    $detailBahan = array_map(fn ($r) => ['biaya' => round($r['biaya'], 2)] + $r, $rincian);

    // === 2. [NONAKTIF SEMENTARA] Overhead dari AnggaranBulanan dinonaktifkan ===
    // $periode = now()->format('Y-m');
    // $anggaran = AnggaranBulanan::where('umkm_id', $umkm->id)
    //     ->where('periode', $periode)->first();
    // $overheadPerUnit = 0.0;
    // if ($anggaran) {
    //     $target = (float) ($anggaran->target_unit ?? 0);
    //     $total  = (float) ($anggaran->total ?? 0);
    //     $overheadPerUnit = $target > 0 ? ($total / $target) : 0.0;
    // }
    $overheadPerUnit = 0.0; // sementara 0 selama fitur Anggaran dinonaktifkan

    // === 3. Estimasi HPP total (berdasarkan histori biaya bahan, tanpa overhead sementara) ===
    $hpp = round($biayaBahan + $overheadPerUnit, 2);

    // === 4. Margin & Saran Harga Jual ===
    $marginTarget = (float) ($request->input('margin', 0));
    $saranHarga   = $hpp > 0 ? round($hpp * (1 + $marginTarget / 100)) : 0;

    $hargaJualNow  = (float) ($produk->harga_jual ?? 0);
    $marginAktual  = ($hpp > 0 && $hargaJualNow > 0)
        ? round((($hargaJualNow - $hpp) / $hpp) * 100, 1)
        : null;

    // === 5. Simpan HPP estimasi ke produk ===
    $produk->update(['harga_pokok' => $hpp]);

    // === 6. Response ===
    if ($request->expectsJson()) {
        return response()->json([
            'hpp'             => $hpp,
            'biaya_bahan'     => round($biayaBahan, 2),
            'overhead'        => round($overheadPerUnit, 2),
            'detail_bahan'    => $detailBahan,
            'margin_target'   => $marginTarget,
            'saran_harga'     => $saranHarga,
            'margin_aktual'   => $marginAktual,
            'harga_jual_now'  => $hargaJualNow,
            'periode_overhead'=> 'n/a (anggaran nonaktif)',

        ]);
    }

    return redirect()
        ->route('umkm.produk.edit', $produk->id)
        ->with('success', 'HPP Estimasi: Rp ' . number_format($hpp, 0, ',', '.') .
            ($overheadPerUnit > 0 ? ' (termasuk overhead Rp ' . number_format($overheadPerUnit, 0, ',', '.') . '/unit)' : ''));
}


    /**
     * Product origin from the form (2026-11-29). Without a choice (old forms, seeders) a
     * product with a recipe is 'dibuat', otherwise 'layanan'; if the business profile does
     * not offer that origin, a service or else ready goods is used (2026-12-09). A chosen origin
     * must fit the profile; an existing product may keep its current origin. Made goods
     * need a recipe.
     */
    private function asalDari(Request $request, ?Produk $produk = null): string
    {
        $adaResep = collect($request->bahan_id ?? [])->filter(
            fn ($id, $i) => $id && (float) ($request->qty[$i] ?? 0) > 0
        )->isNotEmpty();

        $boleh = $this->asalBoleh($produk);
        $dipilih = $request->input('asal');

        if ($dipilih && !in_array($dipilih, $boleh, true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'asal' => 'Asal produk ini tidak sesuai profil usaha Anda.',
            ]);
        }

        $asal = $dipilih ?: ($produk?->asal && !$request->has('bahan_id') ? $produk->asal : ($adaResep ? 'dibuat' : 'layanan'));
        // Not offered: a service keeps its recipe for use at sale, other goods become ready goods.
        $asal = collect([$asal, 'layanan', 'dibeli'])->first(fn ($a) => in_array($a, $boleh, true)) ?? $boleh[0];

        if ($asal === 'dibuat' && !$adaResep) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'asal' => 'Produk yang dibuat sendiri perlu resep bahan. Isi komposisi/resep, atau pilih asal lain.',
            ]);
        }

        return $asal;
    }

    /** Origins the form offers: those of the business profile, plus the product's current one. */
    private function asalBoleh(?Produk $produk = null): array
    {
        $boleh = Produk::asalBoleh(auth()->user()->umkm);

        if ($produk?->asal && !in_array($produk->asal, $boleh, true)) {
            $boleh[] = $produk->asal;
        }

        return $boleh;
    }
}
