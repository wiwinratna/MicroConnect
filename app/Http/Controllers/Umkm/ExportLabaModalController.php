<?php

namespace App\Http\Controllers\Umkm;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Umkm\Concerns\MembacaPeriode;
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

        $title = "Laporan Laba Rugi - " . Carbon::parse($awal)->translatedFormat('F Y');
        $filename = "Laba_Rugi_" . $umkm->nama_usaha . "_" . $bulan;

        return $this->exportService->toPdf('exports.pdf.laba_rugi', $data + compact(
            'umkm', 'awal', 'akhir', 'title'
        ), $filename);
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

        $title = "Laporan Posisi Keuangan (Neraca) - Per " . Carbon::parse($akhir)->translatedFormat('d F Y');
        $filename = "Neraca_" . $umkm->nama_usaha . "_" . $bulan;

        return $this->exportService->toPdf('exports.pdf.neraca', $data + compact(
            'umkm', 'awal', 'akhir', 'title'
        ), $filename);
    }
}
