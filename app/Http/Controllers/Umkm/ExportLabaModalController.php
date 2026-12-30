<?php

namespace App\Http\Controllers\Umkm;

use App\Helpers\FeatureAccess;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Umkm\Concerns\MembacaPeriode;
use App\Models\Umkm;
use App\Services\CalkService;
use App\Services\ExportService;
use App\Services\LabaModalService;
use App\Services\NeracaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** PDF export of Laba Rugi, Perubahan Modal and Neraca. */
class ExportLabaModalController extends Controller
{
    use MembacaPeriode;

    public function __construct(
        private ExportService $exportService,
        private LabaModalService $hitung,
    ) {
    }

    public function labaRugi(Request $request)
    {
        $umkm = Auth::user()->umkm;
        [$awal, $akhir, $bulan] = $this->getPeriode($request);

        $data = $this->hitung->labaRugi($umkm, $awal, $akhir);
        $calk = $this->calk($umkm, $bulan, $akhir, $data);

        $title = "Laporan Laba Rugi - " . Carbon::parse($awal)->translatedFormat('F Y');
        $filename = "Laba_Rugi_" . $umkm->nama_usaha . "_" . $bulan;

        return $this->exportService->toPdf('exports.pdf.laba_rugi', $data + compact(
            'umkm', 'awal', 'akhir', 'title', 'calk'
        ), $filename);
    }

    /** Note numbers for the statements; null when this level has no CaLK. */
    private function calk(Umkm $umkm, string $bulan, string $akhir, array $labaRugi, ?array $neraca = null): ?array
    {
        return FeatureAccess::can('calk')
            ? app(CalkService::class)->susun($umkm, $bulan, $neraca ?? app(NeracaService::class)->hitung($umkm, $akhir), $labaRugi)
            : null;
    }

    public function perubahanModal(Request $request)
    {
        $umkm = Auth::user()->umkm;
        [$awal, $akhir, $bulan] = $this->getPeriode($request);

        $data = $this->hitung->perubahanModal($umkm, $awal, $akhir);

        $title = "Laporan Perubahan Modal - " . Carbon::parse($awal)->translatedFormat('F Y');
        $filename = "Perubahan_Modal_" . $umkm->nama_usaha . "_" . $bulan;

        return $this->exportService->toPdf('exports.pdf.perubahan_modal', $data + compact(
            'umkm', 'awal', 'akhir', 'title'
        ), $filename);
    }

    /** Balance sheet at the end of the chosen month. */
    public function neraca(Request $request, NeracaService $neraca)
    {
        $umkm = Auth::user()->umkm;
        [$awal, $akhir, $bulan] = $this->getPeriode($request);

        $data = $neraca->hitung($umkm, $akhir);
        $calk = $this->calk($umkm, $bulan, $akhir, $this->hitung->labaRugi($umkm, $awal, $akhir), $data);

        $title = "Laporan Posisi Keuangan (Neraca) - Per " . Carbon::parse($akhir)->translatedFormat('j F Y');
        $filename = "Neraca_" . $umkm->nama_usaha . "_" . $bulan;

        return $this->exportService->toPdf('exports.pdf.neraca', $data + compact(
            'umkm', 'awal', 'akhir', 'title', 'calk'
        ), $filename);
    }
}
