<?php

namespace App\Http\Controllers\Umkm;

use App\Http\Controllers\Controller;
use App\Models\PenilaianLevel;
use App\Models\UmkmLevel;
use App\Services\PendampinganService;
use DomainException;
use Illuminate\Http\Request;

/**
 * Hasil penilaian untuk UMKM (FR-14). UMKM hanya melihat penilaian miliknya sendiri.
 */
class PenilaianController extends Controller
{
    public function index()
    {
        $umkm = auth()->user()->umkm;

        $penilaian = $umkm
            ? PenilaianLevel::with(['detail.indikator', 'levelRekomendasi', 'levelAkhir', 'pendampingan.opsi'])
                ->where('umkm_id', $umkm->id)
                ->orderByDesc('tanggal_penilaian')
                ->orderByDesc('id')
                ->get()
            : collect();

        return view('umkm.penilaian.index', compact('penilaian', 'umkm') + [
            'levels' => UmkmLevel::orderBy('urutan')->get(),
        ]);
    }

    /** FR-37: the UMKM answers the mentoring offer once: chosen options, or "Tidak perlu". */
    public function pendampingan(Request $request, PendampinganService $layanan, $id)
    {
        $umkm = auth()->user()->umkm;
        abort_unless($umkm, 404);

        $data = $request->validate([
            'aksi'    => ['required', 'in:ikuti,tolak'],
            'pilih'   => ['nullable', 'array'],
            'pilih.*' => ['integer'],
        ]);

        try {
            $layanan->jawab((int) $id, $umkm->id, $data['pilih'] ?? [], $data['aksi'] === 'tolak');
        } catch (DomainException $e) {
            return redirect()->route('umkm.penilaian.index')->with('error', $e->getMessage());
        }

        return redirect()->route('umkm.penilaian.index')->with('success', $data['aksi'] === 'tolak'
            ? 'Terima kasih, jawaban Anda sudah dikirim.'
            : 'Pilihan pendampingan terkirim. Admin KADIN akan menghubungi Anda.');
    }
}
