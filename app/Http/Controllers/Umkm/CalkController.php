<?php

namespace App\Http\Controllers\Umkm;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Umkm\Concerns\MembacaPeriode;
use App\Services\CalkService;
use App\Services\ExportService;
use App\Services\LabaModalService;
use App\Services\NeracaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Notes to the financial statements (FR-41): the UMKM's own note and the PDF export. */
class CalkController extends Controller
{
    use MembacaPeriode;

    public function __construct(private CalkService $calk)
    {
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'bulan' => ['required', 'date_format:Y-m'],
            'isi'   => ['nullable', 'string', 'max:2000'],
        ], ['isi.max' => 'Catatan tambahan paling banyak 2.000 huruf.']);

        $this->calk->simpanCatatan(Auth::user()->umkm, $data['bulan'], $data['isi'] ?? null);

        return redirect(route('umkm.laporan.index', ['bulan' => $data['bulan']]) . '#tab-calk')
            ->with('success', 'Catatan tambahan disimpan.');
    }

    public function pdf(Request $request, NeracaService $neraca, LabaModalService $labaModal, ExportService $ekspor)
    {
        $umkm = Auth::user()->umkm;
        [$awal, $akhir, $bulan] = $this->getPeriode($request);

        $calk = $this->calk->susun($umkm, $bulan, $neraca->hitung($umkm, $akhir), $labaModal->labaRugi($umkm, $awal, $akhir));
        $title = 'Catatan atas Laporan Keuangan - ' . Carbon::parse($awal)->translatedFormat('F Y');

        return $ekspor->toPdf('exports.pdf.calk', compact('umkm', 'awal', 'akhir', 'title', 'calk'), "CaLK_{$umkm->nama_usaha}_{$bulan}");
    }
}
