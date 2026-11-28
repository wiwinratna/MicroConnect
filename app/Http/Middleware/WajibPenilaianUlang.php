<?php

namespace App\Http\Middleware;

use App\Models\PenilaianLevel;
use App\Services\PenilaianUlangService;
use Closure;
use Illuminate\Http\Request;

/**
 * While a reassessment period is open, an active UMKM that has not filled it yet is
 * sent to the reassessment form before using any other menu (owner decision
 * 2026-11-28). UMKM assessed on or after the period start (e.g. approved during the
 * period) are not asked again. The level never changes automatically (BR-01).
 */
class WajibPenilaianUlang
{
    /** Routes that stay reachable while the reassessment is pending. */
    private const BOLEH = [
        'umkm.penilaian-ulang.index',
        'umkm.penilaian-ulang.store',
        'umkm.penilaian.index',
        'umkm.notifikasi.index',
        'password.change',
        'password.change.update',
        'logout',
    ];

    public function __construct(private PenilaianUlangService $layanan) {}

    public function handle(Request $request, Closure $next)
    {
        $umkm = $request->user()?->umkm;

        if (!$umkm || in_array($request->route()?->getName(), self::BOLEH, true)) {
            return $next($request);
        }

        $periode = $this->layanan->periodeBerlaku();

        if (!$periode || $this->layanan->sudahMengisi($umkm, $periode)) {
            return $next($request);
        }

        $baruDinilai = PenilaianLevel::where('umkm_id', $umkm->id)
            ->whereDate('tanggal_penilaian', '>=', $periode->tanggal_mulai->toDateString())
            ->exists();

        if ($baruDinilai) {
            return $next($request);
        }

        return redirect()->route('umkm.penilaian-ulang.index')
            ->with('wajib_penilaian', true)
            ->with('warning', 'Periode penilaian ulang sedang dibuka. Isi kuesioner ini dulu sebelum memakai menu lain.');
    }
}
