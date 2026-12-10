<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OpsiPendampingan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Admin manages the mentoring options (FR-39). Options are never deleted, only deactivated,
 * so past offers keep their names.
 */
class OpsiPendampinganController extends Controller
{
    public function index()
    {
        return view('admin.pendampingan.opsi', [
            'opsi' => OpsiPendampingan::orderBy('urutan')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        OpsiPendampingan::create($data + [
            'kode'   => $this->kodeBaru($data['nama']),
            'urutan' => (int) OpsiPendampingan::max('urutan') + 1,
            'aktif'  => true,
        ]);

        return redirect()->route('admin.pendampingan.opsi.index')->with('success', 'Opsi pendampingan ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $opsi = OpsiPendampingan::findOrFail($id);
        $opsi->update($this->validasi($request, $opsi->id));

        return redirect()->route('admin.pendampingan.opsi.index')->with('success', 'Opsi pendampingan disimpan.');
    }

    public function ubahStatus($id)
    {
        $opsi = OpsiPendampingan::findOrFail($id);
        $opsi->update(['aktif' => !$opsi->aktif]);

        return redirect()->route('admin.pendampingan.opsi.index')->with('success', $opsi->aktif
            ? 'Opsi diaktifkan kembali.'
            : 'Opsi dinonaktifkan dan tidak ditawarkan lagi.');
    }

    private function validasi(Request $request, ?int $abaikanId = null): array
    {
        $data = $request->validate([
            'nama'            => ['required', 'string', 'max:100', Rule::unique('opsi_pendampingan', 'nama')->ignore($abaikanId)],
            'deskripsi'       => ['nullable', 'string', 'max:255'],
            'kelompok'        => ['required', Rule::in(['inti', 'opsional'])],
            'tingkat_minimal' => ['nullable', 'required_if:kelompok,inti', Rule::in(array_keys(OpsiPendampingan::TINGKAT))],
        ], [
            'nama.required'               => 'Nama opsi wajib diisi.',
            'nama.max'                    => 'Nama opsi terlalu panjang (maksimal 100 karakter).',
            'nama.unique'                 => 'Nama opsi ini sudah ada.',
            'deskripsi.max'               => 'Keterangan terlalu panjang (maksimal 255 karakter).',
            'kelompok.*'                  => 'Pilih kelompok: utama atau opsional.',
            'tingkat_minimal.required_if' => 'Pendampingan utama perlu tingkat minimal.',
            'tingkat_minimal.in'          => 'Tingkat minimal tidak valid.',
        ]);

        // Optional options are never part of the points, so they carry no level.
        if ($data['kelompok'] === 'opsional') {
            $data['tingkat_minimal'] = null;
        }

        return $data;
    }

    private function kodeBaru(string $nama): string
    {
        $dasar = Str::limit(Str::slug($nama, '_'), 30, '') ?: 'opsi';
        $kode = $dasar;

        for ($i = 2; OpsiPendampingan::where('kode', $kode)->exists(); $i++) {
            $kode = $dasar . '_' . $i;
        }

        return $kode;
    }
}
