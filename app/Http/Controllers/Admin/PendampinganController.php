<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OpsiPendampingan;
use App\Models\PenilaianLevel;
use App\Models\PenilaianPendampingan;
use App\Services\PendampinganService;
use App\Services\RekomendasiPendampinganService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Mentoring after a re-assessment (FR-38), one row per UMKM per assessment period
 * (owner decision 2026-12-10); the detail page lists each option and marks it done.
 */
class PendampinganController extends Controller
{
    public const TAB = [
        'diminta'    => 'Diminta',
        'menunggu'   => 'Menunggu jawaban',
        'selesai'    => 'Selesai',
        'tidak_ikut' => 'Tidak ikut',
    ];

    public function index(Request $request)
    {
        $tab = array_key_exists($request->status, self::TAB) ? $request->status : 'diminta';
        $opsiId = $request->integer('opsi') ?: null;

        $daftar = $this->tab($tab)
            ->with(['umkm.level', 'periode', 'pendampingan.opsi'])
            ->withCount([
                'pendampingan as jumlah_diminta' => fn ($q) => $q->where('status', 'dipilih'),
                'pendampingan as jumlah_selesai' => fn ($q) => $q->where('status', 'selesai'),
            ])
            ->when($opsiId, fn ($q) => $q->whereHas('pendampingan', fn ($p) => $p->where('opsi_id', $opsiId)
                ->whereIn('status', $tab === 'menunggu' ? ['ditawarkan'] : ['dipilih', 'selesai'])))
            ->orderByDesc('respon_pendampingan_pada')->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        // UMKM with an open request per option, shown as quick filters.
        $ringkasan = PenilaianPendampingan::where('status', 'dipilih')
            ->selectRaw('opsi_id, COUNT(*) AS jumlah')->groupBy('opsi_id')->pluck('jumlah', 'opsi_id');

        return view('admin.pendampingan.index', [
            'daftar'    => $daftar,
            'tab'       => $tab,
            'jumlahTab' => collect(array_keys(self::TAB))->mapWithKeys(fn ($t) => [$t => $this->tab($t)->count()]),
            'opsiId'    => $opsiId,
            'opsi'      => OpsiPendampingan::orderBy('urutan')->orderBy('id')->get(),
            'ringkasan' => $ringkasan,
        ]);
    }

    public function show(RekomendasiPendampinganService $rekomendasi, $id)
    {
        $penilaian = PenilaianLevel::with(['umkm.level', 'umkm.user', 'periode', 'levelAkhir', 'pendampingan.opsi'])
            ->whereHas('pendampingan')->findOrFail($id);

        return view('admin.pendampingan.show', [
            'penilaian' => $penilaian,
            'rek'       => $rekomendasi->untuk($penilaian),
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

    /** Assessments with an offer, narrowed to one tab. */
    private function tab(string $tab): Builder
    {
        $q = PenilaianLevel::query()->whereHas('pendampingan');
        $punya = fn (array $status) => fn ($p) => $p->whereIn('status', $status);

        return match ($tab) {
            'menunggu'   => $q->whereNull('respon_pendampingan_pada'),
            'diminta'    => $q->whereHas('pendampingan', $punya(['dipilih'])),
            'selesai'    => $q->whereNotNull('respon_pendampingan_pada')
                ->whereDoesntHave('pendampingan', $punya(['dipilih']))
                ->whereHas('pendampingan', $punya(['selesai'])),
            default      => $q->whereNotNull('respon_pendampingan_pada')
                ->whereDoesntHave('pendampingan', $punya(['dipilih', 'selesai'])),
        };
    }
}
