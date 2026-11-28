<?php

namespace App\Services;

use App\Models\JurnalUmum;
use App\Models\Penjualan;
use App\Models\Umkm;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Figures for the UMKM dashboard (owner requests 2026-11-29): the key numbers are on the
 * dashboard so owners need not open the report menu. Money in and money out are the
 * debits and credits of the cash account 111 (same basis as the cash summary report);
 * profit or loss comes from LabaModalService (same as the Laba Rugi report); remaining
 * cash is the 111 balance at the end of the range. Each figure is compared with the
 * same-length range just before it.
 */
class DashboardUmkmService
{
    public function __construct(
        private PenilaianUlangService $penilaianUlang,
        private LabaModalService $labaModal,
    ) {}

    /**
     * @return array{pemasukan: float, pengeluaran: float, laba: float, transaksi: int, sisaKas: float,
     *               trenPemasukan: ?float, trenPengeluaran: ?float, trenLaba: ?float}
     */
    public function ringkasan(Umkm $umkm, Carbon $mulai, Carbon $akhir): array
    {
        $hari = $mulai->copy()->startOfDay()->diffInDays($akhir->copy()->startOfDay()) + 1;
        $mulaiLalu = $mulai->copy()->subDays($hari)->startOfDay();
        $akhirLalu = $mulai->copy()->subDay()->endOfDay();

        $sekarang = $this->angka($umkm, $mulai, $akhir);
        $lalu = $this->angka($umkm, $mulaiLalu, $akhirLalu);

        $sisaKas = (float) JurnalUmum::where('umkm_id', $umkm->id)->where('kode_akun', '111')
            ->where('tanggal', '<=', $akhir->toDateString())->sum(DB::raw('debit - kredit'));

        return $sekarang + [
            'sisaKas'         => $sisaKas,
            'trenPemasukan'   => $this->tren($sekarang['pemasukan'], $lalu['pemasukan']),
            'trenPengeluaran' => $this->tren($sekarang['pengeluaran'], $lalu['pengeluaran']),
            'trenLaba'        => $this->tren($sekarang['laba'], $lalu['laba']),
        ];
    }

    /**
     * Money in and money out per day, aligned with the dashboard's date labels.
     *
     * @return array{masuk: float[], keluar: float[]}
     */
    public function harian(Umkm $umkm, Carbon $mulai, Carbon $akhir): array
    {
        $perHari = JurnalUmum::where('umkm_id', $umkm->id)->where('kode_akun', '111')
            ->whereBetween('tanggal', [$mulai->toDateString(), $akhir->toDateString()])
            ->selectRaw('DATE(tanggal) as tgl, SUM(debit) as masuk, SUM(kredit) as keluar')
            ->groupBy('tgl')->get()->keyBy('tgl');

        $hasil = ['masuk' => [], 'keluar' => []];
        for ($d = $mulai->copy()->startOfDay(); $d->lte($akhir); $d->addDay()) {
            $baris = $perHari[$d->toDateString()] ?? null;
            $hasil['masuk'][] = (float) ($baris->masuk ?? 0);
            $hasil['keluar'][] = (float) ($baris->keluar ?? 0);
        }

        return $hasil;
    }

    /**
     * Short reminders for the owner, most urgent first; a tip when there is nothing.
     *
     * @return array<int, array{ikon: string, warna: string, judul: string, teks: string, url: ?string, tombol: ?string}>
     */
    public function informasi(Umkm $umkm, ?object $iuranBelumLunas, int $jumlahStokMenipis): array
    {
        $info = [];

        $periode = $this->penilaianUlang->periodeBerlaku();
        if ($periode && !$this->penilaianUlang->sudahMengisi($umkm, $periode)) {
            $info[] = $this->item('clipboard-check', 'warning', 'Penilaian ulang dibuka',
                'Isi kuesioner sampai ' . $periode->tanggal_selesai->translatedFormat('d F Y') . '.',
                route('umkm.penilaian-ulang.index'), 'Isi sekarang');
        }

        if ($iuranBelumLunas) {
            $info[] = $this->item('wallet', 'danger', 'Iuran belum dibayar',
                'Iuran ' . rupiah($iuranBelumLunas->nominal) . ' menunggu pembayaran.',
                route('umkm.iuran.index'), 'Bayar');
        }

        if ($umkm->profilPerluDilengkapi()) {
            $info[] = $this->item('user-round-pen', 'primary', 'Lengkapi Profil UMKM',
                'Periksa data usaha dan cara mencatat persediaan.', route('umkm.profile'), 'Buka profil');
        }

        if ($jumlahStokMenipis > 0) {
            $info[] = $this->item('package', 'warning', 'Stok bahan menipis',
                $jumlahStokMenipis . ' bahan hampir habis.', null, null);
        }

        if ($info === []) {
            $info[] = $this->item('lightbulb', 'success', 'Tips hari ini',
                'Catat setiap penjualan dan pengeluaran di hari yang sama agar laporan selalu tepat.',
                route('umkm.laporan.index'), 'Lihat laporan');
        }

        return $info;
    }

    private function angka(Umkm $umkm, Carbon $mulai, Carbon $akhir): array
    {
        $kas = JurnalUmum::where('umkm_id', $umkm->id)->where('kode_akun', '111')
            ->whereBetween('tanggal', [$mulai->toDateString(), $akhir->toDateString()])
            ->selectRaw('COALESCE(SUM(debit), 0) as masuk, COALESCE(SUM(kredit), 0) as keluar')->first();

        return [
            'pemasukan'   => (float) $kas->masuk,
            'pengeluaran' => (float) $kas->keluar,
            'laba'        => (float) $this->labaModal->labaRugi($umkm, $mulai->toDateString(), $akhir->toDateString())['labaBersih'],
            'transaksi'   => (int) Penjualan::where('umkm_id', $umkm->id)->whereBetween('tanggal', [$mulai, $akhir])->count(),
        ];
    }

    /** Percent change; null when there is nothing (positive) to compare with. */
    private function tren(float $sekarang, float $lalu): ?float
    {
        return $lalu > 0 ? round(($sekarang - $lalu) / $lalu * 100, 1) : null;
    }

    private function item(string $ikon, string $warna, string $judul, string $teks, ?string $url, ?string $tombol): array
    {
        return compact('ikon', 'warna', 'judul', 'teks', 'url', 'tombol');
    }
}
