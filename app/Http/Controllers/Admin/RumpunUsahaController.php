<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RumpunUsaha;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Admin manages business types (jenis produk, table rumpun_usaha) under Module
 * Management. A new type copies the module rules of an existing type, which Admin
 * then adjusts on the Aturan Modul tab. Types are never deleted, only deactivated
 * (BR-10); a deactivated type disappears from new forms but existing UMKM keep it.
 */
class RumpunUsahaController extends Controller
{
    public function index()
    {
        $rumpun = RumpunUsaha::urut()->get();
        $jumlah = DB::table('umkm')->whereNotNull('rumpun')
            ->select('rumpun', DB::raw('count(*) as n'))->groupBy('rumpun')->pluck('n', 'rumpun');

        return view('admin.manajemen-modul.jenis-usaha', [
            'rumpun'  => $rumpun,
            'jumlah'  => $jumlah,
            'caraIsi' => RumpunUsaha::CARA_ISI,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request) + $request->validate([
            'salin_dari' => ['required', Rule::exists('rumpun_usaha', 'kode')],
        ], ['salin_dari.required' => 'Pilih jenis produk yang aturannya disalin.']);

        $kode = Str::of($data['nama'])->lower()->ascii()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->limit(30, '')->value();

        if ($kode === '' || RumpunUsaha::where('kode', $kode)->exists()) {
            throw ValidationException::withMessages(['nama' => 'Jenis produk dengan nama ini sudah ada.']);
        }

        DB::transaction(function () use ($data, $kode, $request) {
            $baru = RumpunUsaha::create([
                'kode'       => $kode,
                'nama'       => $data['nama'],
                'deskripsi'  => $data['deskripsi'] ?? null,
                'persediaan' => $data['persediaan'],
                'produksi'   => $data['produksi'],
                'urutan'     => (int) RumpunUsaha::max('urutan') + 1,
                'aktif'      => true,
            ]);

            // Start from the module rules of the chosen type (one rule per module per type).
            $salinan = DB::table('aturan_modul')->where('rumpun', $data['salin_dari'])->get()
                ->map(fn ($a) => [
                    'modul_id' => $a->modul_id, 'rumpun' => $kode, 'kondisi' => $a->kondisi,
                    'label_tampil' => $a->label_tampil, 'created_at' => now(), 'updated_at' => now(),
                ])->all();
            DB::table('aturan_modul')->insert($salinan);

            $this->catat($request, 'rumpun_usaha.buat', $baru->id, [], $baru->only(['kode', 'nama', 'persediaan', 'produksi']) + ['salin_dari' => $data['salin_dari']]);
        });

        return redirect()->route('admin.jenis-usaha.index')
            ->with('success', 'Jenis produk ditambahkan. Atur modulnya di tab Aturan Modul.');
    }

    public function update(Request $request, $id)
    {
        $rumpun = RumpunUsaha::findOrFail($id);
        $data = $this->validasi($request, $rumpun->id);

        $lama = $rumpun->only(['nama', 'deskripsi', 'persediaan', 'produksi']);
        $rumpun->update($data);
        $this->catat($request, 'rumpun_usaha.ubah', $rumpun->id, $lama, $rumpun->only(array_keys($lama)));

        return redirect()->route('admin.jenis-usaha.index')->with('success', 'Jenis produk disimpan.');
    }

    public function ubahStatus(Request $request, $id)
    {
        $rumpun = RumpunUsaha::findOrFail($id);

        if ($rumpun->aktif && RumpunUsaha::aktif()->count() <= 1) {
            return back()->with('error', 'Minimal harus ada satu jenis produk yang aktif.');
        }

        $rumpun->update(['aktif' => !$rumpun->aktif]);
        $this->catat($request, 'rumpun_usaha.status', $rumpun->id, ['aktif' => !$rumpun->aktif], ['aktif' => $rumpun->aktif]);

        return back()->with('success', $rumpun->aktif
            ? 'Jenis produk diaktifkan kembali.'
            : 'Jenis produk dinonaktifkan. UMKM yang sudah memakainya tidak berubah.');
    }

    private function validasi(Request $request, ?int $abaikanId = null): array
    {
        return $request->validate([
            'nama'       => ['required', 'string', 'max:100', Rule::unique('rumpun_usaha', 'nama')->ignore($abaikanId)],
            'deskripsi'  => ['nullable', 'string', 'max:255'],
            'persediaan' => ['required', Rule::in(array_keys(RumpunUsaha::CARA_ISI))],
            'produksi'   => ['required', Rule::in(array_keys(RumpunUsaha::CARA_ISI))],
        ], [
            'nama.required' => 'Nama jenis produk wajib diisi.',
            'nama.unique'   => 'Jenis produk dengan nama ini sudah ada.',
            'nama.max'      => 'Nama jenis produk terlalu panjang (maksimal 100 karakter).',
            'persediaan.*'  => 'Pilih cara mengisi data persediaan.',
            'produksi.*'    => 'Pilih cara mengisi data produksi.',
        ]);
    }

    private function catat(Request $request, string $aksi, int $id, array $lama, array $baru): void
    {
        DB::table('log_audit')->insert([
            'pengguna_id' => $request->user()->id,
            'aksi'        => $aksi,
            'entitas'     => 'rumpun_usaha',
            'entitas_id'  => $id,
            'data_lama'   => json_encode($lama),
            'data_baru'   => json_encode($baru),
            'waktu'       => now(),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }
}
