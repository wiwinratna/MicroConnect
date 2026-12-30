<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\Umkm;
use App\Models\Ticket;
use App\Services\LabaModalService;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(\Illuminate\Http\Request $request, LabaModalService $labaModal)
    {
        $request->validate([
            'start_month' => 'nullable|date_format:Y-m',
            'end_month'   => 'nullable|date_format:Y-m',
        ]);
        $startMonth = $request->get('start_month', date('Y-m'));
        $endMonth   = $request->get('end_month', date('Y-m'));

        if ($startMonth > $endMonth) {
            $temp = $startMonth;
            $startMonth = $endMonth;
            $endMonth = $temp;
        }

        $start = Carbon::parse($startMonth . '-01')->startOfMonth()->toDateString();
        $end   = Carbon::parse($endMonth . '-01')->endOfMonth()->toDateString();
        
        $startLabel = Carbon::parse($startMonth . '-01')->translatedFormat('F Y');
        $endLabel   = Carbon::parse($endMonth . '-01')->translatedFormat('F Y');
        $periodeString = ($startMonth === $endMonth) ? $startLabel : "$startLabel - $endLabel";

        // Month choices for the filter, in Indonesian ("Desember 2026"): the last 24 months,
        // plus a chosen month that is older than that.
        $pilihanBulan = [];
        for ($i = 0; $i < 24; $i++) {
            $bulan = now()->startOfMonth()->subMonths($i);
            $pilihanBulan[$bulan->format('Y-m')] = $bulan->translatedFormat('F Y');
        }
        foreach ([$startMonth, $endMonth] as $dipilih) {
            if (!isset($pilihanBulan[$dipilih])) {
                $pilihanBulan[$dipilih] = Carbon::parse($dipilih . '-01')->translatedFormat('F Y');
            }
        }
        krsort($pilihanBulan);

        $thresholdMargin = 10;      // batas margin laba operasional (%)

        // 1. SUMMARY METRICS GLOBAL
        $totalUmkm = Umkm::count();
        $totalUmkmAktif = Umkm::where('status', 'aktif')->count();
        
        $levelCounts = DB::table('umkm as u')
            ->leftJoin('umkm_level as ul', 'u.level_id', '=', 'ul.id')
            ->select('ul.kode', DB::raw('count(u.id) as total'))
            ->groupBy('ul.kode')
            ->get()
            ->pluck('total', 'kode'); // e.g ['LVL1' => 10, 'LVL2' => 5]

        $openTickets = Schema::hasTable('tickets') ? Ticket::whereIn('status', ['Open', 'In Progress'])->count() : 0;

        $base = DB::table('umkm as u')
            ->leftJoin('umkm_level as ul', 'u.level_id', '=', 'ul.id')
            ->whereNotNull('u.nama_usaha')
            ->whereRaw("u.nama_usaha != ''")
            ->select(
                'u.id',
                'u.nama_usaha',
                'u.created_at',
                DB::raw("COALESCE(ul.kode, 'NONE') as kode_level"),
                'ul.nama_level'
            )
            ->addSelect(DB::raw("
                (SELECT COALESCE(SUM(kredit - debit), 0) FROM jurnal_umum 
                 WHERE umkm_id = u.id AND kode_akun LIKE '4%' AND tanggal BETWEEN '{$start}' AND '{$end}') as omzet
            "))
            ->addSelect(DB::raw("
                (SELECT COUNT(id) FROM penjualan 
                 WHERE umkm_id = u.id AND tanggal BETWEEN '{$start}' AND '{$end}') as trx
            "));

        $umkmStats = clone $base;
        $umkmStats = $umkmStats->get();

        // Profit comes from LabaModalService, the same source as the UMKM's income statement: with
        // the periodic method the cost of goods is in the stock ledger, not in the 5xx journals.
        $adaJurnal = Umkm::whereIn('id', DB::table('jurnal_umum')->select('umkm_id')->whereBetween('tanggal', [$start, $end]))
            ->get()->keyBy('id');

        $umkmStats = $umkmStats->map(function($item) use ($thresholdMargin, $adaJurnal, $labaModal, $start, $end) {

            // Hitung Profitabilitas (tanpa jurnal pada periode ini = laba 0)
            $umkm = $adaJurnal->get($item->id);
            $item->laba_bersih = $umkm ? $labaModal->labaRugi($umkm, $start, $end)['labaBersih'] : 0.0;
            
            if ($item->omzet > 0) {
                $item->margin = round(($item->laba_bersih / $item->omzet) * 100, 2);
            } else {
                $item->margin = null;
            }

            // Hitung Status Kesehatan & Alasan Prioritas
            // 3 Status: Tidak aktif | Perlu pemantauan | Sehat
            $item->alasan_prioritas = '';
            if ($item->trx == 0) {
                $item->status_kesehatan = 'Tidak aktif';
                $item->badge_color = 'secondary';
                $item->score = 0;
                $item->alasan_prioritas = 'Belum ada transaksi';
            } elseif ($item->laba_bersih < 0) {
                $item->status_kesehatan = 'Perlu pemantauan';
                $item->badge_color = 'warning';
                $item->score = 1;
                $item->alasan_prioritas = 'Rugi ' . rupiah(abs($item->laba_bersih));
            } elseif ($item->margin !== null && $item->margin < $thresholdMargin) {
                $item->status_kesehatan = 'Perlu pemantauan';
                $item->badge_color = 'warning';
                $item->score = 1;
                $item->alasan_prioritas = 'Laba hanya ' . number_format($item->margin, 1, ',', '.') . '% dari omzet';
            } else {
                $item->status_kesehatan = 'Sehat';
                $item->badge_color = 'success';
                $item->score = 2;
            }

            return $item;
        });

        // Hitung akumulasi omzet & laba dsb dari total item
        $totalOmzet = $umkmStats->sum('omzet');
        $umkmNolTrx = $umkmStats->where('trx', 0)->count();

        // Bagi kategori untuk blok dashboard
        // Performa Bagus (Top 5 Omzet dengan Status Sehat)
        $topUmkm = $umkmStats->where('score', 2)
                             ->sortByDesc('omzet')
                             ->take(5);

        // Perlu Perhatian (Waspada, atau trx=0) Top Priorities
        // Kita sorting yang score < 2. Utamakan yg ada trx tapi rugi.
        $jumlahPantau = $umkmStats->where('score', '<', 2)->count(); // all of them, not only the rows shown
        $warningUmkm = $umkmStats->where('score', '<', 2)
                                 ->sortBy('score') // 0 = tidak aktif, 1 = waspada
                                 ->sortBy('margin') // margin minus prio 1
                                 ->take(5);

        // Untuk tabel bawah, pagination manual
        $currentPage = \Illuminate\Pagination\Paginator::resolveCurrentPage() ?: 1;
        $perPage = 10;
        $sortedItems = $umkmStats->sortByDesc('omzet')->values();
        
        $allUmkm = (new \Illuminate\Pagination\LengthAwarePaginator(
            $sortedItems->forPage($currentPage, $perPage),
            $sortedItems->count(),
            $perPage,
            $currentPage,
            ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath()]
        ))->withQueryString();

        return view('admin.dashboard', compact(
            'totalUmkmAktif', 'levelCounts', 'totalOmzet', 'umkmNolTrx', 'openTickets',
            'topUmkm', 'warningUmkm', 'jumlahPantau', 'allUmkm',
            'startMonth', 'endMonth', 'periodeString', 'pilihanBulan'
        ));
    }
}
