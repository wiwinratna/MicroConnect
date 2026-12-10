<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OpsiPendampingan;
use App\Models\PenilaianPendampingan;
use App\Services\PendampinganService;
use DomainException;
use Illuminate\Http\Request;

/**
 * Mentoring requested by UMKM after a re-assessment (FR-38): filter per option so KADIN can
 * group UMKM with the same need, then mark each request done.
 */
class PendampinganController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->status, ['dipilih', 'selesai'], true) ? $request->status : 'dipilih';
        $opsiId = $request->integer('opsi') ?: null;

        $daftar = PenilaianPendampingan::with(['opsi', 'penilaian.umkm.level', 'penilaian.periode'])
            ->where('status', $status)
            ->when($opsiId, fn ($q) => $q->where('opsi_id', $opsiId))
            ->orderByDesc($status === 'selesai' ? 'selesai_pada' : 'dipilih_pada')
            ->paginate(20)
            ->withQueryString();

        // Count of open requests per option, shown as quick filters.
        $ringkasan = PenilaianPendampingan::where('status', 'dipilih')
            ->selectRaw('opsi_id, COUNT(*) AS jumlah')->groupBy('opsi_id')->pluck('jumlah', 'opsi_id');

        return view('admin.pendampingan.index', [
            'daftar'    => $daftar,
            'status'    => $status,
            'opsiId'    => $opsiId,
            'opsi'      => OpsiPendampingan::orderBy('urutan')->orderBy('id')->get(),
            'ringkasan' => $ringkasan,
        ]);
    }

    public function selesai(Request $request, PendampinganService $layanan, $id)
    {
        try {
            $baris = $layanan->selesai((int) $id, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', e($e->getMessage()));
        }

        $baris->load(['opsi', 'penilaian.umkm']);

        return back()->with('success', e($baris->opsi?->nama . ' untuk ' . $baris->penilaian?->umkm?->nama_usaha . ' ditandai selesai.'));
    }
}
